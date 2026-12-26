<?php

use App\Console\Commands\SendTenderDocumentReminders;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Models\User;
use App\Notifications\ProjectManagement\TenderDocumentAssigned;
use App\Notifications\ProjectManagement\TenderDocumentDeadlineReminder;
use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Projects → Management → a project's tender documents
|--------------------------------------------------------------------------
|
| The checklist of papers a tender needs (owner, 2026-12-23), written from the
| details page: only while the project is Upcoming, files only by the responsible
| member or the manager (a super admin may always), files kept on a
| private disk and opened through gated, audited routes, and the whole story
| written on the *project's* history (ARCHITECTURE.md §9.3).
|
*/

/**
 * A signed-in user working in the company, holding the given tender-document
 * actions and the right to see projects, optionally linked to an employee.
 *
 * @param  list<string>  $actions
 */
function tdActor(Company $company, array $actions = [], ?Employee $employee = null): User
{
    $user = userWithPermissions('projects.management.projects.view', ...array_map(fn (string $action): string => "projects.management.tender-documents.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    $employee?->forceFill(['user_id' => $user->id])->saveQuietly();

    return $user;
}

/**
 * An account holding the seeded `project-member` role and nothing else, linked
 * to the employee — what a team member really signs in with.
 */
function tdProjectMember(Company $company, Employee $employee): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('project-member');
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    $employee->forceFill(['user_id' => $user->id])->saveQuietly();

    return $user;
}

function tdRoute(ProjectStage $stage, string $verb, Project $project, ?TenderDocument $document = null, ?TenderDocumentFile $file = null): string
{
    return route("projects.management.{$stage->value}.tender-documents.{$verb}", array_filter([$project, $document, $file]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function tdPayload(array $overrides = []): array
{
    return ['name' => 'Trade licence', 'description' => 'Current copy', 'remarks' => null, 'upload_deadline' => now()->addDays(10)->toDateString(), 'project_member_id' => null, ...$overrides];
}

function tdAudits(Project $project, string $event)
{
    return AuditLog::where('event', $event)->where('auditable_type', 'project')->where('auditable_id', $project->id)->get();
}

function tdPdf(string $name = 'a.pdf', int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
}

beforeEach(function () {
    Storage::fake('local');

    $this->company = Company::factory()->create();
    $this->project = Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create();
});

/*
| Access
*/

test('each write is refused without its own permission', function (string $method, string $verb, bool $needsDocument, bool $needsFile) {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();

    $this->actingAs(tdActor($this->company))
        ->{$method}(tdRoute(ProjectStage::Upcoming, $verb, $this->project, $needsDocument ? $document : null, $needsFile ? $file : null), tdPayload())
        ->assertForbidden();
})->with([
    'add' => ['post', 'store', false, false],
    'change' => ['put', 'update', true, false],
    'remove' => ['delete', 'destroy', true, false],
    'upload' => ['post', 'files.store', true, false],
    'remove a file' => ['delete', 'files.destroy', true, true],
]);

test('the project-manager role may manage tender documents and the viewer may not', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create()->assignRole('project-manager');
    $viewer = User::factory()->create()->assignRole('viewer');

    foreach (['create', 'update', 'delete', 'upload'] as $action) {
        expect($manager->can("projects.management.tender-documents.{$action}"))->toBeTrue()
            ->and($viewer->can("projects.management.tender-documents.{$action}"))->toBeFalse();
    }
});

/*
| Writing the checklist
*/

test('a document is added, stamped with the company, and the project\'s history says so', function () {
    $member = ProjectMember::factory()->for($this->project)->create();

    $this->actingAs(tdActor($this->company, ['create']));
    config(['audit.console' => true]);

    $response = $this->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), tdPayload(['project_member_id' => $member->id, 'name' => '  Trade   licence ']));

    assertToast($response, 'success');

    $document = TenderDocument::query()->sole();

    expect($document->name)->toBe('Trade licence')
        ->and($document->company_id)->toBe($this->company->id)
        ->and($document->project_member_id)->toBe($member->id)
        ->and($document->inserted_by)->not->toBeNull();

    $audit = tdAudits($this->project, 'tender-documents-changed')->sole();

    expect($audit->old_values)->toBe([])
        ->and($audit->new_values['tender_document'])->toBe('Trade licence')
        ->and($audit->new_values['responsible'])->toContain($member->employee->name);
});

test('a document the rules refuse is named by its field', function (Closure $payload, string $field) {
    TenderDocument::factory()->for($this->project)->create(['name' => 'Trade licence']);
    $this->project->forceFill(['tender_submission_at' => now()->addDays(5)])->save();

    $this->actingAs(tdActor($this->company, ['create']))
        ->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), $payload())
        ->assertSessionHasErrors($field);

    expect(TenderDocument::query()->count())->toBe(1);
})->with([
    'no name' => [fn () => tdPayload(['name' => '']), 'name'],
    'a name the project has, in other case' => [fn () => tdPayload(['name' => 'TRADE LICENCE']), 'name'],
    'no deadline' => [fn () => tdPayload(['upload_deadline' => '']), 'upload_deadline'],
    'a deadline after the tender submission' => [fn () => tdPayload(['name' => 'Other', 'upload_deadline' => now()->addDays(9)->toDateString()]), 'upload_deadline'],
    'a member of another project' => [fn () => tdPayload(['name' => 'Other', 'project_member_id' => ProjectMember::factory()->create()->id]), 'project_member_id'],
]);

test('the same name is fine on another project', function () {
    TenderDocument::factory()->create(['name' => 'Trade licence']);

    $this->actingAs(tdActor($this->company, ['create']))
        ->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), tdPayload())
        ->assertSessionDoesntHaveErrors();

    expect(TenderDocument::query()->where('project_id', $this->project->id)->count())->toBe(1);
});

test('a document is changed and the history keeps before and after; saving nothing new records nothing', function () {
    $document = TenderDocument::factory()->for($this->project)->create(['name' => 'Tax return', 'upload_deadline' => '2027-03-01']);

    $this->actingAs(tdActor($this->company, ['update']));
    config(['audit.console' => true]);

    $payload = tdPayload(['name' => 'Tax return', 'upload_deadline' => '2027-03-09', 'description' => $document->description]);

    assertToast($this->put(tdRoute(ProjectStage::Upcoming, 'update', $this->project, $document), $payload), 'success');

    $audit = tdAudits($this->project, 'tender-documents-changed')->sole();

    expect($audit->old_values['upload_deadline'])->toBe('2027-03-01')
        ->and($audit->new_values['upload_deadline'])->toBe('2027-03-09');

    $this->put(tdRoute(ProjectStage::Upcoming, 'update', $this->project, $document->refresh()), $payload);

    expect(tdAudits($this->project, 'tender-documents-changed'))->toHaveCount(1);
});

test('a document keeps its own name when it is saved', function () {
    $document = TenderDocument::factory()->for($this->project)->create(['name' => 'Tax return']);

    $this->actingAs(tdActor($this->company, ['update']))
        ->put(tdRoute(ProjectStage::Upcoming, 'update', $this->project, $document), tdPayload(['name' => 'Tax return']))
        ->assertSessionDoesntHaveErrors();
});

test('every write is refused once the project has left Upcoming', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $document = TenderDocument::factory()->for($project)->create();

    $actor = tdActor($this->company, ['create', 'update', 'delete', 'upload'], $project->manager);

    assertToast($this->actingAs($actor)->post(tdRoute(ProjectStage::Running, 'store', $project), tdPayload()), 'warning');
    assertToast($this->put(tdRoute(ProjectStage::Running, 'update', $project, $document), tdPayload(['name' => 'New'])), 'warning');
    assertToast($this->delete(tdRoute(ProjectStage::Running, 'destroy', $project, $document)), 'warning');
    assertToast($this->post(tdRoute(ProjectStage::Running, 'files.store', $project, $document), ['files' => [tdPdf()]]), 'warning');

    expect(TenderDocument::query()->count())->toBe(1)
        ->and($document->refresh()->name)->not->toBe('New');
});

test('deleting a document removes its files from the disk and says what it was', function () {
    $document = TenderDocument::factory()->for($this->project)->create(['name' => 'Audit report']);
    $file = TenderDocumentFile::factory()->for($document, 'document')->create(['original_name' => 'audit.pdf']);
    Storage::disk('local')->put($file->path, 'bytes');

    $this->actingAs(tdActor($this->company, ['delete']));
    config(['audit.console' => true]);

    assertToast($this->delete(tdRoute(ProjectStage::Upcoming, 'destroy', $this->project, $document)), 'success');

    expect(TenderDocument::query()->count())->toBe(0)
        ->and(TenderDocumentFile::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);

    $audit = tdAudits($this->project, 'tender-documents-changed')->sole();
    expect($audit->old_values['tender_document'])->toBe('Audit report')
        ->and($audit->old_values['files'])->toBe(['audit.pdf']);
});

test('another company\'s document is a 404', function () {
    $other = Project::factory()->inStage(ProjectStage::Upcoming)->create();
    $document = TenderDocument::factory()->for($other)->create();

    $this->actingAs(tdActor($this->company, ['update']))
        ->put(tdRoute(ProjectStage::Upcoming, 'update', $other, $document), tdPayload())
        ->assertNotFound();

    $this->put(tdRoute(ProjectStage::Upcoming, 'update', $this->project, $document), tdPayload())->assertNotFound();
});

/*
| Who may upload
*/

test('only the responsible member or the manager may upload to an assigned document', function (string $who, bool $allowed) {
    $member = ProjectMember::factory()->for($this->project)->create();
    $teammate = ProjectMember::factory()->for($this->project)->create();
    $document = TenderDocument::factory()->for($this->project)->create(['project_member_id' => $member->id]);

    $employee = match ($who) {
        'assignee' => $member->employee,
        'manager' => $this->project->manager,
        'teammate' => $teammate->employee,
        'outsider' => Employee::factory()->for($this->company)->create(),
        'no employee' => null,
    };

    $response = $this->actingAs(tdActor($this->company, ['upload'], $employee))
        ->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $document), ['files' => [tdPdf()]]);

    assertToast($response, $allowed ? 'success' : 'warning');
    expect(TenderDocumentFile::query()->count())->toBe($allowed ? 1 : 0);
})->with([
    'the responsible member' => ['assignee', true],
    'the manager' => ['manager', true],
    'another member' => ['teammate', false],
    'an employee outside the team' => ['outsider', false],
    'an account with no employee' => ['no employee', false],
]);

test('the project-member role uploads the document it is responsible for, and no one else\'s', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $teammate = ProjectMember::factory()->for($this->project)->create();
    $mine = TenderDocument::factory()->for($this->project)->create(['project_member_id' => $member->id]);
    $theirs = TenderDocument::factory()->for($this->project)->create(['project_member_id' => $teammate->id]);

    $this->actingAs(tdProjectMember($this->company, $member->employee));

    assertToast($this->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $mine), ['files' => [tdPdf()]]), 'success');
    assertToast($this->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $theirs), ['files' => [tdPdf()]]), 'warning');

    expect(TenderDocumentFile::query()->pluck('tender_document_id')->all())->toBe([$mine->id]);

    // Uploading is all it gains: the checklist itself is still not theirs to write.
    $this->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), tdPayload())->assertForbidden();
});

test('with nobody responsible, the manager or any member may upload', function (string $who, bool $allowed) {
    $teammate = ProjectMember::factory()->for($this->project)->create();
    $document = TenderDocument::factory()->for($this->project)->create();

    $employee = match ($who) {
        'teammate' => $teammate->employee,
        'manager' => $this->project->manager,
        'outsider' => Employee::factory()->for($this->company)->create(),
    };

    $response = $this->actingAs(tdActor($this->company, ['upload'], $employee))
        ->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $document), ['files' => [tdPdf()]]);

    assertToast($response, $allowed ? 'success' : 'warning');
})->with([
    'a member' => ['teammate', true],
    'the manager' => ['manager', true],
    'an outsider' => ['outsider', false],
]);

test('a super admin may upload to any document, with no employee and not on the team, and the history names them', function (bool $assigned) {
    $member = ProjectMember::factory()->for($this->project)->create();
    $document = TenderDocument::factory()->for($this->project)->create(['project_member_id' => $assigned ? $member->id : null]);
    $admin = superAdmin();
    $admin->companies()->attach($this->company);
    $admin->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($admin);
    config(['audit.console' => true]);

    $response = $this->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $document), ['files' => [tdPdf()]]);

    assertToast($response, 'success');
    expect(TenderDocumentFile::query()->count())->toBe(1)
        ->and(TenderDocumentFile::query()->sole()->inserted_by)->toBe($admin->id)
        ->and(tdAudits($this->project, 'tender-documents-changed')->sole()->user_id)->toBe($admin->id);

    $file = TenderDocumentFile::query()->sole();
    assertToast($this->delete(tdRoute(ProjectStage::Upcoming, 'files.destroy', $this->project, $document, $file)), 'success');
})->with(['assigned to someone else' => [true], 'unassigned' => [false]]);

test('a super admin is still held to the Upcoming-only rule', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $document = TenderDocument::factory()->for($project)->create();
    $admin = superAdmin();
    $admin->companies()->attach($this->company);
    $admin->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    assertToast($this->actingAs($admin)->post(tdRoute(ProjectStage::Running, 'files.store', $project, $document), ['files' => [tdPdf()]]), 'warning');
    expect(TenderDocumentFile::query()->count())->toBe(0);
});

test('the details page tells a super admin they may upload, and a signed-in outsider not', function () {
    TenderDocument::factory()->for($this->project)->create();
    $admin = superAdmin();
    $admin->companies()->attach($this->company);
    $admin->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($admin)->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tenderDocuments.0.can_upload', true));

    $this->actingAs(tdActor($this->company, ['upload'], Employee::factory()->for($this->company)->create()))
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tenderDocuments.0.can_upload', false));
});

/*
| Files
*/

test('files are stored privately under a random name, and the history names them', function () {
    $document = TenderDocument::factory()->for($this->project)->create();

    $this->actingAs(tdActor($this->company, ['upload'], $this->project->manager));
    config(['audit.console' => true]);

    $docx = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    $response = $this->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $document), ['files' => [
        tdPdf('licence.pdf', 120),
        UploadedFile::fake()->image('scan.png', 200, 200),
        UploadedFile::fake()->create('letter.docx', 80, $docx),
    ]]);

    assertToast($response, 'success');
    $response->assertSessionHas('inertia.flash_data.toast.message', '3 files uploaded.');

    $files = TenderDocumentFile::query()->orderBy('id')->get();

    expect($files->pluck('original_name')->all())->toBe(['licence.pdf', 'scan.png', 'letter.docx'])
        ->and($files->pluck('mime')->all())->toBe(['application/pdf', 'image/png', $docx])
        ->and($files->first()->company_id)->toBe($this->company->id)
        ->and($files->first()->inserted_by)->not->toBeNull()
        ->and($files->first()->path)->toStartWith('tender-documents/')->not->toContain('licence');

    foreach ($files as $file) {
        Storage::disk('local')->assertExists($file->path);
    }

    expect(tdAudits($this->project, 'tender-documents-changed')->sole()->new_values['files_uploaded'])->toBe(['licence.pdf', 'scan.png', 'letter.docx']);
});

test('a file the rules refuse is named by its field', function (Closure $files, string $field) {
    $document = TenderDocument::factory()->for($this->project)->create();

    $this->actingAs(tdActor($this->company, ['upload'], $this->project->manager))
        ->post(tdRoute(ProjectStage::Upcoming, 'files.store', $this->project, $document), ['files' => $files()])
        ->assertSessionHasErrors($field);

    expect(TenderDocumentFile::query()->count())->toBe(0);
})->with([
    'none' => [fn () => [], 'files'],
    'a text file' => [fn () => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], 'files.0'],
    'a script' => [fn () => [UploadedFile::fake()->create('evil.php', 10, 'application/x-php')], 'files.0'],
    'an SVG' => [fn () => [UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')], 'files.0'],
    'a file over 20 MB' => [fn () => [tdPdf('big.pdf', 20481)], 'files.0'],
]);

test('removing a file deletes its bytes and the history says so', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();
    Storage::disk('local')->put($file->path, 'bytes');

    $this->actingAs(tdActor($this->company, ['upload'], $this->project->manager));
    config(['audit.console' => true]);

    assertToast($this->delete(tdRoute(ProjectStage::Upcoming, 'files.destroy', $this->project, $document, $file)), 'success');

    Storage::disk('local')->assertMissing($file->path);
    expect(TenderDocumentFile::query()->count())->toBe(0)
        ->and(tdAudits($this->project, 'tender-documents-changed')->sole()->old_values['files_removed'])->toBe([$file->original_name]);
});

test('another document\'s file is a 404', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $other = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($other, 'document')->create();

    $this->actingAs(tdActor($this->company, ['upload'], $this->project->manager))
        ->delete(tdRoute(ProjectStage::Upcoming, 'files.destroy', $this->project, $document, $file))
        ->assertNotFound();
});

/*
| Opening and downloading
*/

test('a PDF is shown inline, safely, and the view is recorded on the project', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create(['original_name' => 'licence.pdf']);
    Storage::disk('local')->put($file->path, '%PDF-1.4 fake');

    config(['audit.console' => true]);

    $response = $this->actingAs(tdActor($this->company))->get(tdRoute(ProjectStage::Upcoming, 'files.view', $this->project, $document, $file));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toContain('inline')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");

    $audit = tdAudits($this->project, 'tender-document-viewed')->sole();
    expect($audit->new_values)->toBe(['tender_document' => $document->name, 'file' => 'licence.pdf']);
});

test('a DOCX is not shown inline, but downloads, and the download is recorded', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create([
        'original_name' => 'letter.docx',
        'path' => 'tender-documents/abc.docx',
        'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);
    Storage::disk('local')->put($file->path, 'docx bytes');

    config(['audit.console' => true]);
    $this->actingAs(tdActor($this->company));

    $this->get(tdRoute(ProjectStage::Upcoming, 'files.view', $this->project, $document, $file))->assertStatus(415);
    expect(tdAudits($this->project, 'tender-document-viewed'))->toHaveCount(0);

    $response = $this->get(tdRoute(ProjectStage::Upcoming, 'files.download', $this->project, $document, $file));

    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('letter.docx')
        ->and(tdAudits($this->project, 'tender-document-downloaded'))->toHaveCount(1);
});

test('a file is gated by the project view permission and the company', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();
    Storage::disk('local')->put($file->path, '%PDF');

    $noView = User::factory()->create();
    $noView->companies()->attach($this->company);
    $noView->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($noView)->get(tdRoute(ProjectStage::Upcoming, 'files.view', $this->project, $document, $file))->assertForbidden();

    $this->actingAs(tdActor(Company::factory()->create()))
        ->get(tdRoute(ProjectStage::Upcoming, 'files.view', $this->project, $document, $file))
        ->assertNotFound();
});

test('a file stays readable after the project has moved on', function () {
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();
    Storage::disk('local')->put($file->path, '%PDF');

    $url = tdRoute(ProjectStage::Upcoming, 'files.view', $this->project, $document, $file);
    $this->project->forceFill(['stage' => ProjectStage::Running])->save();

    $this->actingAs(tdActor($this->company))->get($url)->assertOk();
});

/*
| The team and the project
*/

test('deactivating a member responsible for a document transfers it to the chosen successor', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $successor = ProjectMember::factory()->for($this->project)->create();
    $documents = TenderDocument::factory()->for($this->project)->count(2)->create(['project_member_id' => $member->id]);

    $user = userWithPermissions('projects.management.projects.view', 'projects.management.members.deactivate');
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $response = $this->actingAs($user)->patch(route('projects.management.upcoming.members.deactivate', [$this->project, $member]), [
        'successor_member_id' => $successor->id,
    ]);

    assertToast($response, 'success');
    expect($member->refresh()->isActive())->toBeFalse()
        ->and(TenderDocument::query()->whereKey($documents->pluck('id'))->pluck('project_member_id')->unique()->all())->toBe([$successor->id]);
});

test('permanently deleting a project removes its documents\' files from the disk', function () {
    $this->project->delete();
    $document = TenderDocument::factory()->for($this->project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();
    Storage::disk('local')->put($file->path, 'bytes');

    $user = userWithPermissions('projects.management.projects.force-delete');
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($user)->delete(route('projects.management.upcoming.force-delete', $this->project))->assertRedirect();

    expect(Project::withTrashed()->whereKey($this->project->id)->exists())->toBeFalse()
        ->and(TenderDocumentFile::withoutGlobalScopes()->count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);
});

test('the details page carries the documents, their state and whether this reader may upload', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $pending = TenderDocument::factory()->for($this->project)->create(['name' => 'A pending one', 'upload_deadline' => now()->addDays(4)->toDateString(), 'project_member_id' => $member->id]);
    TenderDocument::factory()->for($this->project)->create(['name' => 'B overdue', 'upload_deadline' => now()->subDays(2)->toDateString()]);
    $teammate = ProjectMember::factory()->for($this->project)->create();
    $done = TenderDocument::factory()->for($this->project)->create(['name' => 'C done', 'upload_deadline' => now()->subDay()->toDateString(), 'project_member_id' => $teammate->id]);
    TenderDocumentFile::factory()->for($done, 'document')->create();

    $this->actingAs(tdActor($this->company, ['upload'], $member->employee))
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/show')
            ->where('tenderDocumentsEditable', true)
            ->has('tenderDocuments', 3)
            ->where('tenderDocuments.0.name', 'B overdue')
            ->where('tenderDocuments.0.state', 'overdue')
            ->where('tenderDocuments.0.can_upload', true)
            ->where('tenderDocuments.1.state', 'uploaded')
            ->where('tenderDocuments.1.can_upload', false)
            ->where('tenderDocuments.2.id', $pending->id)
            ->where('tenderDocuments.2.state', 'pending')
            ->where('tenderDocuments.2.can_upload', true)
            ->where('tenderDocuments.2.responsible.name', $member->employee->name)
            ->missing('tenderDocuments.1.files.0.path'));
});

test('on any other stage the documents are shown but nothing may be uploaded', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    TenderDocument::factory()->for($project)->create();

    $this->actingAs(tdActor($this->company, ['upload'], $project->manager))
        ->get(route('projects.management.running.show', $project))
        ->assertInertia(fn ($page) => $page
            ->where('tenderDocumentsEditable', false)
            ->has('tenderDocuments', 1)
            ->where('tenderDocuments.0.can_upload', false));
});

/*
| Notifications
*/

test('the responsible member and the manager are told of an assignment, but not the one who made it', function () {
    Notification::fake();

    $member = ProjectMember::factory()->for($this->project)->create();
    $memberUser = User::factory()->create();
    $member->employee->forceFill(['user_id' => $memberUser->id])->saveQuietly();
    $managerUser = User::factory()->create();
    $this->project->manager->forceFill(['user_id' => $managerUser->id])->saveQuietly();

    $this->actingAs(tdActor($this->company, ['create']))
        ->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), tdPayload(['project_member_id' => $member->id]));

    Notification::assertSentTo($memberUser, TenderDocumentAssigned::class);
    Notification::assertSentTo($managerUser, TenderDocumentAssigned::class, function (TenderDocumentAssigned $notification) use ($managerUser) {
        return $notification->toArray($managerUser)['url']
            === route('projects.management.upcoming.show', ['project' => $this->project, 'tab' => 'documents'], absolute: false);
    });
    Notification::assertCount(2);
});

test('nobody is told when a document is added with nobody responsible', function () {
    Notification::fake();

    $this->actingAs(tdActor($this->company, ['create']))->post(tdRoute(ProjectStage::Upcoming, 'store', $this->project), tdPayload());

    Notification::assertNothingSent();
});

test('nobody is told again when the responsible member is unchanged', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $memberUser = User::factory()->create();
    $member->employee->forceFill(['user_id' => $memberUser->id])->saveQuietly();
    $document = TenderDocument::factory()->for($this->project)->create(['project_member_id' => $member->id]);

    Notification::fake();
    $this->actingAs(tdActor($this->company, ['update']))
        ->put(tdRoute(ProjectStage::Upcoming, 'update', $this->project, $document), tdPayload(['project_member_id' => $member->id, 'name' => 'Renamed']));

    Notification::assertNothingSent();
});

/*
| The daily reminder
*/

test('the reminder goes out three days before, on the day and every day overdue, and not in between', function (int $days, bool $reminded) {
    Notification::fake();

    $manager = User::factory()->create();
    $this->project->manager->forceFill(['user_id' => $manager->id])->saveQuietly();
    TenderDocument::factory()->for($this->project)->create(['upload_deadline' => now()->addDays($days)->toDateString()]);

    $this->artisan(SendTenderDocumentReminders::class)->assertSuccessful();

    $reminded
        ? Notification::assertSentTo($manager, TenderDocumentDeadlineReminder::class)
        : Notification::assertNothingSent();
})->with([
    'four days before' => [4, false],
    'three days before' => [3, true],
    'two days before' => [2, false],
    'one day before' => [1, false],
    'the day itself' => [0, true],
    'a day overdue' => [-1, true],
    'a month overdue' => [-30, true],
]);

test('the reminder reaches the responsible member as well as the manager, once each', function () {
    Notification::fake();

    $member = ProjectMember::factory()->for($this->project)->create();
    $memberUser = User::factory()->create();
    $member->employee->forceFill(['user_id' => $memberUser->id])->saveQuietly();
    $managerUser = User::factory()->create();
    $this->project->manager->forceFill(['user_id' => $managerUser->id])->saveQuietly();
    TenderDocument::factory()->for($this->project)->create(['upload_deadline' => now()->toDateString(), 'project_member_id' => $member->id]);

    $this->artisan(SendTenderDocumentReminders::class)->assertSuccessful();

    Notification::assertSentToTimes($memberUser, TenderDocumentDeadlineReminder::class, 1);
    Notification::assertSentToTimes($managerUser, TenderDocumentDeadlineReminder::class, 1);
});

test('the reminder stops once a file is uploaded, the project leaves Upcoming or is deleted', function (Closure $stop) {
    Notification::fake();

    $manager = User::factory()->create();
    $this->project->manager->forceFill(['user_id' => $manager->id])->saveQuietly();
    $document = TenderDocument::factory()->for($this->project)->create(['upload_deadline' => now()->toDateString()]);
    $stop($this->project, $document);

    $this->artisan(SendTenderDocumentReminders::class)->assertSuccessful();

    Notification::assertNothingSent();
})->with([
    'a file was uploaded' => [fn (Project $project, TenderDocument $document) => TenderDocumentFile::factory()->for($document, 'document')->create()],
    'the project moved to Evaluation' => [fn (Project $project) => $project->forceFill(['stage' => ProjectStage::Evaluation])->save()],
    'the project was deleted' => [fn (Project $project) => $project->delete()],
]);

test('an account that is not active is not reminded', function () {
    Notification::fake();

    $manager = User::factory()->inactive()->create();
    $this->project->manager->forceFill(['user_id' => $manager->id])->saveQuietly();
    TenderDocument::factory()->for($this->project)->create(['upload_deadline' => now()->toDateString()]);

    $this->artisan(SendTenderDocumentReminders::class)->assertSuccessful();

    Notification::assertNothingSent();
});

test('the reminder is scheduled for 09:00 every day', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'tender-documents:send-reminders'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 9 * * *');
});
