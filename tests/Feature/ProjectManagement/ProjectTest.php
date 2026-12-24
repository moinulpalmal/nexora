<?php

use App\Commands\Admin\CompanyDeletionGuard;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Admin\Country;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderType;
use App\Models\User;
use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Projects → Management → the six stage lists
|--------------------------------------------------------------------------
|
| One company-scoped table cut by `ProjectStage` (ARCHITECTURE.md §9.10): every
| read and write is the selected company's, `company_id`, `code` and `stage`
| never come from the browser, the code is generated, a project is created only
| on Upcoming, and `{project}` resolves only inside the stage of the route it is
| reached from.
|
*/

const PROJECT_PERMISSIONS = ['view', 'create', 'update', 'delete', 'restore', 'force-delete', 'change-stage', 'reopen'];

/**
 * A user holding the permissions *and* working in the company — an actor
 * missing either fails every test for the wrong reason.
 */
function projectActor(Company $company, string ...$actions): User
{
    $user = userWithPermissions(...array_map(fn (string $action): string => "projects.management.projects.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $user;
}

/**
 * A valid create/update payload whose client and manager belong to the company,
 * and whose currency is one an active country uses.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function projectPayload(Company $company, array $overrides = []): array
{
    Country::factory()->create(['currency_code' => 'BDT']);

    return [
        'name' => 'Warehouse fit-out',
        'client_id' => Client::factory()->for($company)->create()->id,
        'tender_type_id' => null,
        'manager_employee_id' => Employee::factory()->for($company)->create()->id,
        'billing_method' => ProjectBillingMethod::Milestone->value,
        'currency' => 'BDT',
        'start_date' => '2027-01-10',
        'end_date' => '2027-06-30',
        'budget' => '1250000.50',
        'description' => null,
        'status' => RecordStatus::Active->value,
        ...$overrides,
    ];
}

/**
 * A chosen tender type with the three fields it makes required.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function tenderPayload(array $overrides = []): array
{
    return [
        'tender_type_id' => TenderType::factory()->create()->id,
        'tender_security_amount' => '50000.00',
        'tender_submission_at' => '2027-01-05T14:00',
        'tender_description' => 'Open tender.',
        ...$overrides,
    ];
}

/**
 * The routes of one stage, by name suffix.
 */
function stageRoute(ProjectStage $stage, string $verb, mixed $project = null): string
{
    return route("projects.management.{$stage->value}.{$verb}", $project);
}

/*
| Access
*/

test('guests are sent to the login page', function () {
    $this->get(route('projects.management.upcoming'))->assertRedirect(route('login'));
});

test('a list is refused without the view permission', function (ProjectStage $stage) {
    $this->actingAs(projectActor(Company::factory()->create()))
        ->get(route("projects.management.{$stage->value}"))
        ->assertForbidden();
})->with(ProjectStage::cases());

test('each write is refused without its own permission', function (string $method, string $verb, bool $trashed) {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    if ($trashed) {
        $project->delete();
    }

    $this->actingAs(projectActor($company, 'view'))
        ->{$method}(stageRoute(ProjectStage::Upcoming, $verb, $project), ['stage' => 'running'])
        ->assertForbidden();
})->with([
    'update' => ['put', 'update', false],
    'delete' => ['delete', 'destroy', false],
    'change stage' => ['patch', 'stage', false],
    'restore' => ['put', 'restore', true],
    'force delete' => ['delete', 'force-delete', true],
]);

test('creating is refused without the create permission', function () {
    $company = Company::factory()->create();

    $this->actingAs(projectActor($company, 'view'))
        ->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company))
        ->assertForbidden();
});

test('only the Upcoming list has a create route', function () {
    expect(Route::has('projects.management.upcoming.store'))->toBeTrue();

    foreach (ProjectStage::cases() as $stage) {
        if ($stage !== ProjectStage::Upcoming) {
            expect(Route::has("projects.management.{$stage->value}.store"))->toBeFalse();
        }
    }
});

test('the project-manager role holds every project permission and the viewer only view', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create()->assignRole('project-manager');
    $viewer = User::factory()->create()->assignRole('viewer');

    foreach (PROJECT_PERMISSIONS as $action) {
        expect($manager->can("projects.management.projects.{$action}"))->toBeTrue()
            ->and($viewer->can("projects.management.projects.{$action}"))->toBe($action === 'view');
    }
});

/*
| Listing and scoping
*/

test('each list shows only its own stage and the selected company\'s projects', function (ProjectStage $stage) {
    [$mine, $theirs] = Company::factory()->count(2)->create();

    foreach (ProjectStage::cases() as $other) {
        Project::factory()->for($mine)->inStage($other)->create(['name' => "Mine {$other->value}"]);
    }
    Project::factory()->for($theirs)->inStage($stage)->create(['name' => 'Theirs']);

    $this->actingAs(projectActor($mine, 'view'))
        ->get(route("projects.management.{$stage->value}"))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/index')
            ->where('company.id', $mine->id)
            ->where('stage.value', $stage->value)
            ->has('projects.data', 1)
            ->where('projects.data.0.name', "Mine {$stage->value}")
            ->where('counts', ['active' => 1, 'trashed' => 0]),
        );
})->with(ProjectStage::cases());

test('the deleted tab lists only that stage\'s deleted projects', function () {
    $company = Company::factory()->create();
    Project::factory()->for($company)->create(['name' => 'Live']);
    Project::factory()->for($company)->create(['name' => 'Gone'])->delete();
    Project::factory()->for($company)->inStage(ProjectStage::Running)->create()->delete();

    $this->actingAs(projectActor($company, 'view'))
        ->get(route('projects.management.upcoming', ['view' => 'trashed']))
        ->assertInertia(fn ($page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Gone')
            ->where('counts', ['active' => 1, 'trashed' => 1]),
        );
});

test('the list offers the company\'s clients and managers and the active currencies', function () {
    [$mine, $theirs] = Company::factory()->count(2)->create();
    $client = Client::factory()->for($mine)->create();
    Client::factory()->for($theirs)->create();
    Country::factory()->create(['currency_code' => 'USD']);
    Country::factory()->create(['currency_code' => 'XXX', 'status' => RecordStatus::Inactive]);

    $this->actingAs(projectActor($mine, 'view'))
        ->get(route('projects.management.upcoming'))
        ->assertInertia(fn ($page) => $page
            ->has('clients', 1)
            ->where('clients.0.value', $client->id)
            ->where('currencies', fn ($currencies) => collect($currencies)->pluck('value')->all() === ['USD']),
        );
});

test('the list filters on the number, name and client', function (string $column) {
    $company = Company::factory()->create();
    $hit = Project::factory()->for($company)->create(['code' => 'HIT-PRJ-2027-0001', 'name' => 'Alpha Tower']);
    Project::factory()->for($company)->create(['code' => 'MISS-PRJ-2027-0001', 'name' => 'Beta Bridge']);

    $value = match ($column) {
        'code' => 'HIT-',
        'name' => 'pha To',
        'client_id' => (string) $hit->client_id,
    };

    $this->actingAs(projectActor($company, 'view'))
        ->get(route('projects.management.upcoming', ['filter' => [$column => $value]]))
        ->assertInertia(fn ($page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.id', $hit->id),
        );
})->with(['code', 'name', 'client_id']);

test('another company\'s project is a 404', function (string $method, string $verb) {
    [$mine, $theirs] = Company::factory()->count(2)->create();
    $foreign = Project::factory()->for($theirs)->create();

    $this->actingAs(projectActor($mine, 'update', 'delete', 'change-stage'))
        ->{$method}(stageRoute(ProjectStage::Upcoming, $verb, $foreign), projectPayload($mine) + ['stage' => 'running'])
        ->assertNotFound();
})->with([
    'update' => ['put', 'update'],
    'delete' => ['delete', 'destroy'],
    'change stage' => ['patch', 'stage'],
]);

test('a project reached from another stage\'s route is a 404', function (string $method, string $verb) {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create();

    $this->actingAs(projectActor($company, 'update', 'delete', 'change-stage'))
        ->{$method}(stageRoute(ProjectStage::Running, $verb, $project), projectPayload($company) + ['stage' => 'completed'])
        ->assertNotFound();
})->with([
    'update' => ['put', 'update'],
    'delete' => ['delete', 'destroy'],
    'change stage' => ['patch', 'stage'],
]);

test('with no company selected the page says so and lists nothing', function () {
    Project::factory()->create();
    $user = userWithPermissions('projects.management.projects.view');
    $user->companies()->attach(Company::factory()->count(2)->create());

    $this->actingAs($user)
        ->get(route('projects.management.upcoming'))
        ->assertInertia(fn ($page) => $page
            ->where('company', null)
            ->has('projects.data', 0),
        );
});

/*
| Creating
*/

test('a project is created in Upcoming, in the selected company, with a generated code', function () {
    $company = Company::factory()->create(['short_code' => 'ACME']);
    $other = Company::factory()->create();

    $this->actingAs(projectActor($company, 'create'));

    $payload = projectPayload($company, [
        'company_id' => $other->id,
        'code' => 'HACKED',
        'stage' => ProjectStage::Completed->value,
        'description' => '  Phase one.  ',
    ]);

    assertToast($this->post(stageRoute(ProjectStage::Upcoming, 'store'), $payload), 'success');

    $project = Project::withoutGlobalScopes()->sole();

    expect($project->company_id)->toBe($company->id)
        ->and($project->stage)->toBe(ProjectStage::Upcoming)
        ->and($project->code)->toBe('ACME-PRJ-'.now()->year.'-0001')
        ->and($project->description)->toBe('Phase one.')
        ->and($project->budget)->toBe('1250000.50')
        ->and($project->billing_method)->toBe(ProjectBillingMethod::Milestone);
});

test('numbers count up per company and year, deleted projects included', function () {
    [$one, $two] = [Company::factory()->create(['short_code' => 'ONE']), Company::factory()->create(['short_code' => 'TWO'])];
    $year = now()->year;

    Project::factory()->for($one)->create(['code' => "ONE-PRJ-{$year}-0007"])->delete();
    Project::factory()->for($one)->create(['code' => 'ONE-PRJ-2001-0099']);

    $this->actingAs(projectActor($one, 'create'));
    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($one))->assertSessionHasNoErrors();

    $this->actingAs(projectActor($two, 'create'));
    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($two))->assertSessionHasNoErrors();

    expect(Project::withoutGlobalScopes()->pluck('code')->all())
        ->toContain("ONE-PRJ-{$year}-0008", "TWO-PRJ-{$year}-0001");
});

test('creating without a selected company is refused', function () {
    $company = Company::factory()->create();
    $payload = projectPayload($company);
    $user = userWithPermissions('projects.management.projects.create');

    // No client or employee belongs to "no company", so validation refuses first
    // — the controller's own warning is the guard behind it (as `ProductTest`).
    $this->actingAs($user)
        ->post(stageRoute(ProjectStage::Upcoming, 'store'), $payload)
        ->assertSessionHasErrors(['client_id', 'manager_employee_id']);

    expect(Project::withoutGlobalScopes()->count())->toBe(0);
});

test('a malformed field is refused', function (string $field, mixed $value) {
    $company = Company::factory()->create();

    $this->actingAs(projectActor($company, 'create'))
        ->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company, [$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    'name missing' => ['name', ''],
    'client missing' => ['client_id', ''],
    'manager missing' => ['manager_employee_id', ''],
    'billing method out of range' => ['billing_method', 'barter'],
    'currency not in the countries' => ['currency', 'ZZZ'],
    'end before start' => ['end_date', '2026-01-01'],
    'negative tender security' => ['tender_security_amount', '-1'],
    'tender security with three decimals' => ['tender_security_amount', '10.005'],
    'tender submission without a time' => ['tender_submission_at', '2027-01-05'],
    'budget negative' => ['budget', '-1'],
    'budget with three decimals' => ['budget', '10.123'],
    'status out of range' => ['status', 'X'],
]);

test('the client and the manager must be the selected company\'s and active', function (string $field) {
    [$mine, $theirs] = Company::factory()->count(2)->create();

    $foreign = $field === 'client_id'
        ? Client::factory()->for($theirs)->create()->id
        : Employee::factory()->for($theirs)->create()->id;

    $inactive = $field === 'client_id'
        ? Client::factory()->for($mine)->inactive()->create()->id
        : Employee::factory()->for($mine)->inactive()->create()->id;

    $this->actingAs(projectActor($mine, 'create'));

    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($mine, [$field => $foreign]))
        ->assertSessionHasErrors($field);

    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($mine, [$field => $inactive]))
        ->assertSessionHasErrors($field);
})->with(['client_id', 'manager_employee_id']);

test('a tender type is optional, and a deleted one is refused', function () {
    $company = Company::factory()->create();
    $live = TenderType::factory()->create();
    $gone = TenderType::factory()->create();
    $gone->delete();

    $this->actingAs(projectActor($company, 'create'));

    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company, tenderPayload(['tender_type_id' => $live->id])))
        ->assertSessionHasNoErrors();

    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company, tenderPayload(['tender_type_id' => $gone->id])))
        ->assertSessionHasErrors('tender_type_id');

    expect(Project::withoutGlobalScopes()->sole()->tender_type_id)->toBe($live->id);
});

/*
| Editing
*/

test('a project can be edited and keeps an inactive client it already has', function () {
    $company = Company::factory()->create();
    $client = Client::factory()->for($company)->inactive()->create();
    $project = Project::factory()->for($company)->create(['client_id' => $client->id, 'currency' => 'USD']);

    $this->actingAs(projectActor($company, 'update'))
        ->put(stageRoute(ProjectStage::Upcoming, 'update', $project), projectPayload($company, [
            'client_id' => $client->id,
            'currency' => 'USD',
            'name' => 'Renamed',
            'status' => RecordStatus::Inactive->value,
        ]))
        ->assertSessionHasNoErrors();

    expect($project->refresh()->name)->toBe('Renamed')
        ->and($project->status)->toBe(RecordStatus::Inactive)
        ->and($project->code)->toBe($project->code);
});

test('editing never changes the code or the stage', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Running)->create(['code' => 'KEEP-PRJ-2027-0001']);

    $this->actingAs(projectActor($company, 'update'))
        ->put(stageRoute(ProjectStage::Running, 'update', $project), projectPayload($company, ['code' => 'OTHER', 'stage' => 'completed']));

    expect($project->refresh()->code)->toBe('KEEP-PRJ-2027-0001')
        ->and($project->stage)->toBe(ProjectStage::Running);
});

test('a Completed or Cancelled project cannot be edited until it is reopened', function (ProjectStage $stage) {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage($stage)->create(['name' => 'Locked']);

    $this->actingAs(projectActor($company, 'update'));

    assertToast($this->put(stageRoute($stage, 'update', $project), projectPayload($company, ['name' => 'Changed'])), 'warning');

    expect($project->refresh()->name)->toBe('Locked');
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

/*
| The tender fields
*/

test('a tender type makes each tender field required', function (string $field) {
    $company = Company::factory()->create();

    $this->actingAs(projectActor($company, 'create'))
        ->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company, tenderPayload([$field => ''])))
        ->assertSessionHasErrors($field);
})->with(['tender_security_amount', 'tender_submission_at', 'tender_description']);

test('a tendered project keeps a zero security, its typed time and its description', function () {
    $company = Company::factory()->create();

    $this->actingAs(projectActor($company, 'create'))
        ->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company, tenderPayload(['tender_security_amount' => '0'])))
        ->assertSessionHasNoErrors();

    $project = Project::withoutGlobalScopes()->sole();

    expect($project->tender_security_amount)->toBe('0.00')
        ->and($project->tender_submission_at->format('Y-m-d H:i'))->toBe('2027-01-05 14:00')
        ->and($project->tender_description)->toBe('Open tender.');
});

test('a tendered project without the fields still moves stage, and needs them on its next edit', function () {
    $company = Company::factory()->create();
    $tenderType = TenderType::factory()->create();
    $project = Project::factory()->for($company)->create(['tender_type_id' => $tenderType->id]);

    $this->actingAs(projectActor($company, 'update', 'change-stage'));

    assertToast($this->patch(stageRoute(ProjectStage::Upcoming, 'stage', $project), ['stage' => 'running']), 'success');

    $this->put(stageRoute(ProjectStage::Running, 'update', $project), projectPayload($company, ['tender_type_id' => $tenderType->id]))
        ->assertSessionHasErrors(['tender_security_amount', 'tender_submission_at', 'tender_description']);
});

test('the list sorts by the tender submission date', function () {
    $company = Company::factory()->create();
    Project::factory()->for($company)->tendered()->create(['name' => 'Early', 'tender_submission_at' => '2027-01-05 09:00']);
    Project::factory()->for($company)->tendered()->create(['name' => 'Late', 'tender_submission_at' => '2027-03-01 17:00']);

    $this->actingAs(projectActor($company, 'view'))
        ->get(route('projects.management.upcoming', ['sort' => 'tender_submission_at', 'direction' => 'desc']))
        ->assertInertia(fn ($page) => $page
            ->where('projects.data.0.name', 'Late')
            ->where('projects.data.0.tender_submission_at', '2027-03-01T17:00'),
        );
});

/*
| The details page
*/

test('a guest is sent to the login page from a project', function () {
    $project = Project::factory()->create();

    $this->get(stageRoute(ProjectStage::Upcoming, 'show', $project))->assertRedirect(route('login'));
});

test('a project is refused without the view permission', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'update'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project))
        ->assertForbidden();
});

test('the details page shows the project with its contacts, never the manager\'s pay', function () {
    $company = Company::factory()->create();
    $client = Client::factory()->for($company)->create(['contact_person' => 'Nadia', 'email' => 'nadia@client.test']);
    $manager = Employee::factory()->for($company)->create([
        'official_mobile_no' => '01700000000',
        'personal_mobile_no' => '01800000000',
        'monthly_salary' => '99999.00',
    ]);
    $project = Project::factory()->for($company)->tendered()->create([
        'client_id' => $client->id,
        'manager_employee_id' => $manager->id,
    ]);

    $this->actingAs(projectActor($company, 'view'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/show')
            ->where('project.code', $project->code)
            ->where('project.tender_type_name', $project->tenderType->name)
            ->where('project.tender_submission_at', '2027-01-05T14:00')
            ->where('project.client.contact_person', 'Nadia')
            ->where('project.client.email', 'nadia@client.test')
            ->where('project.manager', [
                'employee_code' => $manager->employee_code,
                'name' => $manager->name,
                'designation' => $manager->designation->name,
                'phone' => '01700000000',
                'email' => $manager->email,
            ]),
        );
});

test('an old link forwards to the stage the project is in now', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Running)->create();

    $this->actingAs(projectActor($company, 'view'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project))
        ->assertRedirect(stageRoute(ProjectStage::Running, 'show', $project));
});

test('an old link keeps the open tab when it forwards', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Running)->create();

    $this->actingAs(projectActor($company, 'view'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project).'?tab=documents&other=1')
        ->assertRedirect(stageRoute(ProjectStage::Running, 'show', $project).'?tab=documents');
});

test('a deleted project still opens', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $project->delete();

    $this->actingAs(projectActor($company, 'view'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->whereNot('project.deleted_at', null));
});

test('a project that cannot be shown sends the visitor to the stage\'s list with a warning', function (bool $otherCompany) {
    $company = Company::factory()->create();
    $project = $otherCompany ? Project::factory()->create()->id : 999999;

    $response = $this->actingAs(projectActor($company, 'view'))
        ->get(stageRoute(ProjectStage::Upcoming, 'show', $project));

    assertToast($response->assertRedirect(route('projects.management.upcoming')), 'warning');
})->with(['another company\'s' => true, 'an unknown number' => false]);

test('a stage change made on the page follows the project, toast included', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $page = stageRoute(ProjectStage::Upcoming, 'show', $project);

    $this->actingAs(projectActor($company, 'view', 'change-stage'));

    $this->from($page)
        ->patch(stageRoute(ProjectStage::Upcoming, 'stage', $project), ['stage' => 'running'])
        ->assertRedirect($page);

    assertToast($this->get($page)->assertRedirect(stageRoute(ProjectStage::Running, 'show', $project)), 'success');
});

test('a permanent delete made on the page ends on the list, keeping its own message', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $project->delete();
    $page = stageRoute(ProjectStage::Upcoming, 'show', $project);

    $this->actingAs(projectActor($company, 'view', 'force-delete'));

    $this->from($page)
        ->delete(stageRoute(ProjectStage::Upcoming, 'force-delete', $project))
        ->assertRedirect($page);

    $this->get($page)
        ->assertRedirect(route('projects.management.upcoming'))
        ->assertSessionHas('inertia.flash_data.toast.message', 'Project permanently deleted.');
});

/*
| Changing the stage
*/

test('a project moves to another stage and so to another list, audited', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'change-stage'));
    config(['audit.console' => true]);

    assertToast($this->patch(stageRoute(ProjectStage::Upcoming, 'stage', $project), ['stage' => 'running']), 'success');

    expect($project->refresh()->stage)->toBe(ProjectStage::Running);

    $audit = AuditLog::where('event', 'updated')->where('auditable_type', 'project')->latest('id')->first();

    expect($audit->old_values['stage'])->toBe('upcoming')
        ->and($audit->new_values['stage'])->toBe('running');
});

test('any stage may move to any other, forward or back', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Evaluation)->create();

    $this->actingAs(projectActor($company, 'change-stage'));

    $this->patch(stageRoute(ProjectStage::Evaluation, 'stage', $project), ['stage' => 'completed']);
    expect($project->refresh()->stage)->toBe(ProjectStage::Completed);
});

test('moving a project to the stage it is already in is refused', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'change-stage'));

    assertToast($this->patch(stageRoute(ProjectStage::Upcoming, 'stage', $project), ['stage' => 'upcoming']), 'warning');
});

test('an unknown stage is refused', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'change-stage'))
        ->patch(stageRoute(ProjectStage::Upcoming, 'stage', $project), ['stage' => 'archived'])
        ->assertSessionHasErrors('stage');
});

test('leaving Completed or Cancelled needs the reopen permission', function (ProjectStage $closed) {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage($closed)->create();

    $this->actingAs(projectActor($company, 'change-stage'));
    assertToast($this->patch(stageRoute($closed, 'stage', $project), ['stage' => 'running']), 'warning');
    expect($project->refresh()->stage)->toBe($closed);

    $this->actingAs(projectActor($company, 'change-stage', 'reopen'));
    assertToast($this->patch(stageRoute($closed, 'stage', $project), ['stage' => 'running']), 'success');
    expect($project->refresh()->stage)->toBe(ProjectStage::Running);
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('moving into Completed needs no reopen permission', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->inStage(ProjectStage::Running)->create();

    $this->actingAs(projectActor($company, 'change-stage'));

    assertToast($this->patch(stageRoute(ProjectStage::Running, 'stage', $project), ['stage' => 'completed']), 'success');
});

test('a bulk move writes each row and reports the ones its guard kept', function () {
    $company = Company::factory()->create();
    $running = Project::factory()->for($company)->inStage(ProjectStage::Running)->create(['code' => 'A-1']);
    $alreadyThere = Project::factory()->for($company)->inStage(ProjectStage::Running)->create(['code' => 'A-2']);

    $this->actingAs(projectActor($company, 'change-stage'));

    $response = $this->patch(stageRoute(ProjectStage::Running, 'bulk-stage'), [
        'ids' => [$running->id, $alreadyThere->id],
        'stage' => 'running',
    ]);

    assertToast($response, 'warning');

    $this->patch(stageRoute(ProjectStage::Running, 'bulk-stage'), [
        'ids' => [$running->id, $alreadyThere->id],
        'stage' => 'on-hold',
    ]);

    expect($running->refresh()->stage)->toBe(ProjectStage::OnHold)
        ->and($alreadyThere->refresh()->stage)->toBe(ProjectStage::OnHold);
});

/*
| Deleting
*/

test('a project is soft deleted, restored and permanently deleted', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'delete', 'restore', 'force-delete'));
    config(['audit.console' => true]);

    assertToast($this->delete(stageRoute(ProjectStage::Upcoming, 'destroy', $project)), 'success');
    expect($project->refresh()->trashed())->toBeTrue();

    assertToast($this->put(stageRoute(ProjectStage::Upcoming, 'restore', $project)), 'success');
    expect($project->refresh()->trashed())->toBeFalse();

    $project->delete();
    assertToast($this->delete(stageRoute(ProjectStage::Upcoming, 'force-delete', $project)), 'success');

    expect(Project::withoutGlobalScopes()->withTrashed()->find($project->id))->toBeNull()
        ->and(AuditLog::where('event', 'force-deleted')->where('auditable_type', 'project')->exists())->toBeTrue();
});

test('creating a project is audited with its company', function () {
    $company = Company::factory()->create();

    $this->actingAs(projectActor($company, 'create'));
    config(['audit.console' => true]);

    $this->post(stageRoute(ProjectStage::Upcoming, 'store'), projectPayload($company));

    $audit = AuditLog::where('event', 'created')->where('auditable_type', 'project')->sole();

    expect((int) $audit->new_values['company_id'])->toBe($company->id)
        ->and($audit->new_values['stage'])->toBe('upcoming');
});

test('bulk delete and bulk permanent delete each need their own permission', function (string $verb) {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $this->actingAs(projectActor($company, 'view'))
        ->delete(stageRoute(ProjectStage::Upcoming, $verb), ['ids' => [$project->id]])
        ->assertForbidden();
})->with(['bulk-destroy', 'bulk-force-delete']);

test('bulk delete moves the ticked projects to Deleted and ignores another company\'s', function () {
    [$mine, $theirs] = Company::factory()->count(2)->create();
    $a = Project::factory()->for($mine)->create();
    $b = Project::factory()->for($mine)->create();
    $foreign = Project::factory()->for($theirs)->create();

    $this->actingAs(projectActor($mine, 'delete'));

    assertToast($this->delete(stageRoute(ProjectStage::Upcoming, 'bulk-destroy'), ['ids' => [$a->id, $b->id, $foreign->id]]), 'success');

    expect($a->refresh()->trashed())->toBeTrue()
        ->and($b->refresh()->trashed())->toBeTrue()
        ->and($foreign->refresh()->trashed())->toBeFalse();
});

test('bulk permanent delete destroys the ticked deleted projects', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $project->delete();

    $this->actingAs(projectActor($company, 'force-delete'));

    assertToast($this->delete(stageRoute(ProjectStage::Upcoming, 'bulk-force-delete'), ['ids' => [$project->id]]), 'success');

    expect(Project::withoutGlobalScopes()->withTrashed()->count())->toBe(0);
});

/*
| Deletion guards — what a project holds (ARCHITECTURE.md §9.14)
*/

test('a client a project names cannot be deleted, even permanently', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $client = $project->client;

    $this->actingAs(userWithPermissions('projects.settings.clients.delete', 'projects.settings.clients.force-delete'));
    $actor = User::query()->latest('id')->first();
    $actor->companies()->attach($company);
    $actor->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    assertToast($this->delete(route('projects.settings.clients.destroy', $client)), 'warning');
    expect($client->refresh()->trashed())->toBeFalse();

    // Deleted projects count: the foreign key would refuse the permanent delete anyway.
    $project->delete();
    $client->delete();
    assertToast($this->delete(route('projects.settings.clients.force-delete', $client)), 'warning');
    expect(Client::withoutGlobalScopes()->withTrashed()->find($client->id))->not->toBeNull();
});

test('a tender type a project names cannot be deleted, even permanently', function () {
    $company = Company::factory()->create();
    $tenderType = TenderType::factory()->create();
    $project = Project::factory()->for($company)->create(['tender_type_id' => $tenderType->id]);

    $this->actingAs(userWithPermissions('projects.settings.tender-types.delete', 'projects.settings.tender-types.force-delete'));

    assertToast($this->delete(route('projects.settings.tender-types.destroy', $tenderType)), 'warning');
    expect($tenderType->refresh()->trashed())->toBeFalse();

    $project->delete();
    $tenderType->delete();
    assertToast($this->delete(route('projects.settings.tender-types.force-delete', $tenderType)), 'warning');
    expect(TenderType::withTrashed()->find($tenderType->id))->not->toBeNull();
});

test('an employee who manages a project cannot be deleted, even permanently', function () {
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $manager = $project->manager;

    $user = userWithPermissions('hrm.employees.delete', 'hrm.employees.force-delete');
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    $this->actingAs($user);

    assertToast($this->delete(route('hrm.employees.destroy', $manager)), 'warning');
    expect($manager->refresh()->trashed())->toBeFalse();

    $project->delete();
    $manager->delete();
    assertToast($this->delete(route('hrm.employees.force-delete', $manager)), 'warning');
    expect(Employee::withoutGlobalScopes()->withTrashed()->find($manager->id))->not->toBeNull();
});

test('a company that still has a project cannot be deleted', function () {
    $company = Company::factory()->create();
    Project::factory()->for($company)->create();

    expect(app(CompanyDeletionGuard::class)->blocker($company))->toContain('project');
});
