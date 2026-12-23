<?php

use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use Illuminate\Database\QueryException;

/*
|--------------------------------------------------------------------------
| The tender document repositories, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company (ARCHITECTURE.md §9.10), that a write really stamps its actor
| (§9.3), that a usage count and the reminder's read really ignore every scope
| (§9.14), and that a project takes its documents — and a document its files —
| with it.
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->documents = app(TenderDocumentRepository::class);
    $this->files = app(TenderDocumentFileRepository::class);
});

test('a project\'s documents list by deadline then name, with their member and files, in the selected company only', function () {
    $project = Project::factory()->for($this->company)->create();
    $late = TenderDocument::factory()->for($project)->create(['name' => 'Z late', 'upload_deadline' => '2027-02-01']);
    $beta = TenderDocument::factory()->for($project)->create(['name' => 'Beta', 'upload_deadline' => '2027-01-01']);
    $alpha = TenderDocument::factory()->for($project)->create(['name' => 'Alpha', 'upload_deadline' => '2027-01-01']);
    TenderDocumentFile::factory()->for($alpha, 'document')->create();
    TenderDocument::factory()->for(Project::factory()->for($this->company)->create())->create();
    TenderDocument::factory()->for(Project::factory()->for($this->other)->create())->create();

    $listed = $this->documents->forProject($project);

    expect($listed->pluck('id')->all())->toBe([$alpha->id, $beta->id, $late->id])
        ->and($listed->first()->relationLoaded('files'))->toBeTrue()
        ->and($listed->first()->files)->toHaveCount(1);
});

test('a name is taken ignoring case, only on its own project, and a row may be left out', function () {
    $project = Project::factory()->for($this->company)->create();
    $document = TenderDocument::factory()->for($project)->create(['name' => 'Trade licence']);

    expect($this->documents->nameTaken($project, 'TRADE LICENCE'))->toBeTrue()
        ->and($this->documents->nameTaken($project, 'TRADE LICENCE', $document->id))->toBeFalse()
        ->and($this->documents->nameTaken($project, 'Tax return'))->toBeFalse()
        ->and($this->documents->nameTaken(Project::factory()->for($this->company)->create(), 'Trade licence'))->toBeFalse();
});

test('a created document takes the project\'s company and the actor, and is not mass-assignable past its fields', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();

    $document = $this->documents->create($project, new TenderDocumentData('Trade licence', 'Copy', 'Urgent', '2027-01-10', $member->id));

    expect($document->company_id)->toBe($this->company->id)
        ->and($document->project_id)->toBe($project->id)
        ->and($document->project_member_id)->toBe($member->id)
        ->and($document->upload_deadline->format('Y-m-d'))->toBe('2027-01-10')
        ->and($document->inserted_by)->toBe($this->user->id);

    $this->documents->update($document, new TenderDocumentData('Renamed', null, null, '2027-01-12', null));

    expect($document->refresh()->name)->toBe('Renamed')
        ->and($document->project_member_id)->toBeNull()
        ->and($document->last_updated_by)->toBe($this->user->id);
});

test('the count of documents a member is responsible for ignores every scope', function () {
    $project = Project::factory()->for($this->other)->create();
    $member = ProjectMember::factory()->for($project)->create();
    TenderDocument::factory()->for($project)->count(2)->create(['project_member_id' => $member->id]);

    expect($this->documents->countForMember($member->id))->toBe(2)
        ->and($this->documents->countForMember($member->id + 999))->toBe(0);
});

test('the database refuses to delete a member a document still names', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    TenderDocument::factory()->for($project)->create(['project_member_id' => $member->id]);

    expect(fn () => $member->delete())->toThrow(QueryException::class);
});

test('documents awaiting files are those with none, on a live Upcoming project, due by the date — in every company', function () {
    $mine = Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create();
    $theirs = Project::factory()->for($this->other)->inStage(ProjectStage::Upcoming)->create();

    $due = TenderDocument::factory()->for($mine)->create(['upload_deadline' => '2027-01-05']);
    $dueElsewhere = TenderDocument::factory()->for($theirs)->create(['upload_deadline' => '2027-01-01']);
    TenderDocument::factory()->for($mine)->create(['upload_deadline' => '2027-01-20']);
    $uploaded = TenderDocument::factory()->for($mine)->create(['upload_deadline' => '2027-01-02']);
    TenderDocumentFile::factory()->for($uploaded, 'document')->create();
    TenderDocument::factory()->for(Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create())->create(['upload_deadline' => '2027-01-02']);
    TenderDocument::factory()->for(tap(Project::factory()->for($this->company)->create())->delete())->create(['upload_deadline' => '2027-01-02']);

    expect($this->documents->awaitingFiles('2027-01-10')->pluck('id')->sort()->values()->all())->toBe([$due->id, $dueElsewhere->id]);
});

test('a document is deleted with its files, and a project takes its documents with it', function () {
    $project = Project::factory()->for($this->company)->create();
    $document = TenderDocument::factory()->for($project)->create();
    $file = TenderDocumentFile::factory()->for($document, 'document')->create();

    $this->documents->delete($document);

    expect(TenderDocumentFile::withoutGlobalScopes()->whereKey($file->id)->exists())->toBeFalse();

    $kept = TenderDocument::factory()->for($project)->create();
    TenderDocumentFile::factory()->for($kept, 'document')->create();

    $project->forceDelete();

    expect(TenderDocument::withoutGlobalScopes()->count())->toBe(0)
        ->and(TenderDocumentFile::withoutGlobalScopes()->count())->toBe(0);
});

test('a file takes the document\'s company and the actor, and every stored path of the documents can be listed', function () {
    $project = Project::factory()->for($this->company)->create();
    $document = TenderDocument::factory()->for($project)->create();

    $file = $this->files->create($document, 'licence.pdf', 'tender-documents/x.pdf', 'application/pdf', 1234);

    expect($file->company_id)->toBe($this->company->id)
        ->and($file->inserted_by)->toBe($this->user->id)
        ->and($file->size)->toBe(1234)
        ->and($this->files->pathsForDocuments([$document->id]))->toBe(['tender-documents/x.pdf'])
        ->and($this->files->pathsForDocuments([]))->toBe([])
        ->and($this->files->forDocument($document))->toHaveCount(1);

    $this->files->delete($file);

    expect($this->files->forDocument($document))->toHaveCount(0);
});
