<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use Database\Seeders\ProjectManagement\TenderDocumentSeeder;

/*
|--------------------------------------------------------------------------
| Tender documents demo data
|--------------------------------------------------------------------------
|
| `TenderDocumentSeeder` gives every Upcoming project that has no checklist yet
| three invented papers, without files (owner, 2026-12-23). Idempotent and
| additive; a console write, so each row carries an explicit company and project.
|
*/

function seededDocuments(Project $project)
{
    return TenderDocument::query()->withoutGlobalScopes()->where('project_id', $project->id)->orderBy('id')->get();
}

test('every upcoming project without a checklist gets the three papers, in every company', function () {
    $mine = Project::factory()->for(Company::factory())->inStage(ProjectStage::Upcoming)->create();
    $theirs = Project::factory()->for(Company::factory())->inStage(ProjectStage::Upcoming)->create();

    $this->seed(TenderDocumentSeeder::class);

    foreach ([$mine, $theirs] as $project) {
        $documents = seededDocuments($project);

        expect($documents->pluck('name')->all())->toBe(array_column(TenderDocumentSeeder::DOCUMENTS, 'name'))
            ->and($documents->pluck('company_id')->unique()->all())->toBe([$project->company_id])
            ->and($documents->pluck('project_member_id')->filter()->all())->toBe([]);
    }
});

test('the first paper is the responsibility of the first team member, and one is overdue', function () {
    $project = Project::factory()->inStage(ProjectStage::Upcoming)->create();
    $first = ProjectMember::factory()->for($project)->create();
    ProjectMember::factory()->for($project)->create();

    $this->seed(TenderDocumentSeeder::class);

    $documents = seededDocuments($project);

    expect($documents[0]->project_member_id)->toBe($first->id)
        ->and($documents[1]->project_member_id)->toBeNull()
        ->and($documents[2]->project_member_id)->toBeNull()
        ->and($documents[0]->upload_deadline->lt(today()))->toBeTrue()
        ->and($documents[1]->upload_deadline->gte(today()))->toBeTrue();
});

test('a deadline never falls after the tender submission date', function () {
    $project = Project::factory()->inStage(ProjectStage::Upcoming)->create(['tender_submission_at' => now()->addDays(3)->setTime(14, 0)]);

    $this->seed(TenderDocumentSeeder::class);

    expect(seededDocuments($project)->every(fn (TenderDocument $document): bool => $document->upload_deadline->lte(now()->addDays(3)->startOfDay())))->toBeTrue();
});

test('other stages, deleted projects and projects with a checklist are left alone', function () {
    $running = Project::factory()->inStage(ProjectStage::Running)->create();
    $deleted = tap(Project::factory()->inStage(ProjectStage::Upcoming)->create())->delete();
    $started = Project::factory()->inStage(ProjectStage::Upcoming)->create();
    TenderDocument::factory()->for($started)->create(['name' => 'Own paper']);

    $this->seed(TenderDocumentSeeder::class);

    expect(seededDocuments($running))->toHaveCount(0)
        ->and(seededDocuments($deleted))->toHaveCount(0)
        ->and(seededDocuments($started)->pluck('name')->all())->toBe(['Own paper']);
});

test('running it again adds nothing', function () {
    Project::factory()->inStage(ProjectStage::Upcoming)->create();

    $this->seed(TenderDocumentSeeder::class);
    $once = TenderDocument::query()->withoutGlobalScopes()->count();
    $this->seed(TenderDocumentSeeder::class);

    expect($once)->toBe(3)
        ->and(TenderDocument::query()->withoutGlobalScopes()->count())->toBe(3);
});

test('it does nothing in production', function () {
    Project::factory()->inStage(ProjectStage::Upcoming)->create();
    app()->detectEnvironment(fn (): string => 'production');

    (new TenderDocumentSeeder)->run();

    expect(TenderDocument::query()->withoutGlobalScopes()->count())->toBe(0);
});
