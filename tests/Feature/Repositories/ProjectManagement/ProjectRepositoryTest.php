<?php

use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectRepository;

/*
|--------------------------------------------------------------------------
| The projects repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company and to one stage (ARCHITECTURE.md §9.10), that a write really
| is audited and stamped (§9.3), that the number really counts up, and that a
| usage count really ignores every scope (§9.14).
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create(['short_code' => 'ACME']);
    $this->other = Company::factory()->create(['short_code' => 'OTHR']);

    $user = userWithPermissions();
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($user);

    $this->projects = app(ProjectRepository::class);
});

/**
 * @return array{sort: string, direction: string, per_page: int, filter: array<string, string>}
 */
function projectListState(): array
{
    return ['sort' => 'code', 'direction' => 'asc', 'per_page' => 10, 'filter' => []];
}

test('the list holds one stage of the selected company', function () {
    Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create();
    Project::factory()->for($this->other)->inStage(ProjectStage::Running)->create();

    expect($this->projects->paginateForList(ProjectStage::Running, projectListState(), false)->total())->toBe(1)
        ->and($this->projects->tabCounts(ProjectStage::Running))->toBe(['active' => 1, 'trashed' => 0]);
});

test('a created project starts in Upcoming with the next number of its company and year', function () {
    $first = $this->projects->create($this->company->id, new ProjectData(
        'First',
        Project::factory()->for($this->company)->create()->client_id,
        Project::factory()->for($this->company)->create()->manager_employee_id,
        ProjectBillingMethod::TimeAndMaterials,
        'BDT',
    ));
    $second = $this->projects->create($this->company->id, new ProjectData(
        'Second',
        $first->client_id,
        $first->manager_employee_id,
        ProjectBillingMethod::Milestone,
        'USD',
    ));

    $year = now()->year;

    expect($first->stage)->toBe(ProjectStage::Upcoming)
        ->and($first->code)->toBe("ACME-PRJ-{$year}-0001")
        ->and($second->code)->toBe("ACME-PRJ-{$year}-0002");
});

test('a stage change is audited as an update of the stage', function () {
    $project = Project::factory()->for($this->company)->create();
    config(['audit.console' => true]);

    $this->projects->changeStage($project, ProjectStage::Evaluation);

    $audit = AuditLog::where('auditable_type', 'project')->where('event', 'updated')->latest('id')->first();

    expect($audit->old_values['stage'])->toBe('upcoming')
        ->and($audit->new_values['stage'])->toBe('evaluation');
});

test('the usage counts ignore every scope and include deleted projects', function () {
    $project = Project::factory()->for($this->other)->create();
    $project->delete();

    expect($this->projects->countInCompany($this->other->id))->toBe(1)
        ->and($this->projects->countForClient($project->client_id))->toBe(1)
        ->and($this->projects->countManagedBy($project->manager_employee_id))->toBe(1)
        ->and($this->projects->countForTenderType(999))->toBe(0);
});

test('the details load what the project points at, a deleted writer included', function () {
    $writer = User::factory()->create(['name' => 'Gone Writer']);
    $project = Project::factory()->for($this->company)->tendered()->create();
    $project->forceFill(['inserted_by' => $writer->id])->saveQuietly();
    $writer->delete();

    $loaded = $this->projects->loadDetails($project->refresh());

    expect($loaded->insertedBy->name)->toBe('Gone Writer')
        ->and($loaded->relationLoaded('client'))->toBeTrue()
        ->and($loaded->relationLoaded('tenderType'))->toBeTrue()
        ->and($loaded->manager->relationLoaded('designation'))->toBeTrue();
});
