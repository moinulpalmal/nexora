<?php

use App\Data\ProjectManagement\ProjectMemberData;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use Illuminate\Database\QueryException;

/*
|--------------------------------------------------------------------------
| The project members repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company (ARCHITECTURE.md §9.10), that a write really stamps its actor
| (§9.3), that a usage count really ignores every scope (§9.14) and that a
| project takes its team with it.
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->members = app(ProjectMemberRepository::class);
});

test('a team lists in the order its members joined, with their employee and designation loaded', function () {
    $project = Project::factory()->for($this->company)->create();
    $first = ProjectMember::factory()->for($project)->create();
    $second = ProjectMember::factory()->for($project)->create();
    ProjectMember::factory()->for(Project::factory()->for($this->company)->create())->create();

    $team = $this->members->forProject($project);

    expect($team->pluck('id')->all())->toBe([$first->id, $second->id])
        ->and($team->first()->relationLoaded('employee'))->toBeTrue()
        ->and($team->first()->employee->relationLoaded('designation'))->toBeTrue()
        ->and($this->members->employeeIdsIn($project))->toBe([$first->employee_id, $second->employee_id]);
});

test('another company\'s team is not seen', function () {
    $foreign = Project::factory()->for($this->other)->create();
    ProjectMember::factory()->for($foreign)->create();

    expect(ProjectMember::query()->count())->toBe(0)
        ->and($this->members->employeeIdsIn($foreign))->toBe([]);
});

test('added members take the project\'s company and the actor\'s stamp', function () {
    $project = Project::factory()->for($this->company)->create();
    $employee = Employee::factory()->for($this->company)->create();

    $added = $this->members->addMany($project, [new ProjectMemberData($employee->id, 'Developer')]);

    expect($added)->toHaveCount(1)
        ->and($added[0]->company_id)->toBe($this->company->id)
        ->and($added[0]->project_id)->toBe($project->id)
        ->and($added[0]->inserted_by)->toBe($this->user->id)
        ->and($added[0]->relationLoaded('employee'))->toBeTrue();
});

test('a role change stamps who made it, and deactivating then activating never removes the row', function () {
    $member = ProjectMember::factory()->for(Project::factory()->for($this->company)->create())->create(['role' => 'Developer']);

    $this->members->updateRole($member, 'Lead');

    expect($member->refresh()->role)->toBe('Lead')
        ->and($member->last_updated_by)->toBe($this->user->id);

    $this->members->deactivate($member);

    expect($member->refresh()->isActive())->toBeFalse()
        ->and(ProjectMember::query()->count())->toBe(1);

    $this->members->activate($member);

    expect($member->refresh()->isActive())->toBeTrue();
});

test('only active employees are offered by employeeIdsIn-sensitive callers, through activeEmployeeIdsIn', function () {
    $project = Project::factory()->for($this->company)->create();
    $active = ProjectMember::factory()->for($project)->create();
    $inactive = ProjectMember::factory()->for($project)->create(['status' => 'I']);

    expect($this->members->employeeIdsIn($project))->toBe([$active->employee_id, $inactive->employee_id])
        ->and($this->members->activeEmployeeIdsIn($project))->toBe([$active->employee_id]);
});

test('the deactivation dialog is offered only the project\'s other active members', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    $otherActive = ProjectMember::factory()->for($project)->create();
    ProjectMember::factory()->for($project)->create(['status' => 'I']);
    ProjectMember::factory()->for(Project::factory()->for($this->company)->create())->create();

    expect($this->members->otherActiveMembers($project, $member->id)->pluck('id')->all())->toBe([$otherActive->id]);
});

test('an employee is on a project once', function () {
    $member = ProjectMember::factory()->for(Project::factory()->for($this->company)->create())->create();

    expect(fn () => $this->members->addMany($member->project, [new ProjectMemberData($member->employee_id, 'Again')]))
        ->toThrow(QueryException::class);
});

test('the active teams an employee is on are counted whatever the scope and even when the project is deleted, but a deactivated one is not', function () {
    $employee = Employee::factory()->for($this->other)->create();
    $mine = Project::factory()->for($this->company)->create();
    $theirs = Project::factory()->for($this->other)->create();

    $memberInMine = ProjectMember::factory()->for($mine)->create(['employee_id' => $employee->id, 'company_id' => $this->company->id]);
    ProjectMember::factory()->for($theirs)->create(['employee_id' => $employee->id]);
    $theirs->delete();

    expect($this->members->countForEmployee($employee->id))->toBe(2)
        ->and($this->members->countForEmployee(999))->toBe(0);

    $this->members->deactivate($memberInMine);

    expect($this->members->countForEmployee($employee->id))->toBe(1);
});

test('a project permanently deleted takes its team, and an employee on a team cannot be deleted at the database', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();

    expect(fn () => $member->employee->forceDelete())->toThrow(QueryException::class);

    $project->forceDelete();

    expect(ProjectMember::query()->withoutGlobalScopes()->count())->toBe(0);
});
