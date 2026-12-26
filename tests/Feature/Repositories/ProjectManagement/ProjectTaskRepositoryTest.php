<?php

use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Repositories\ProjectManagement\ProjectTaskRepository;

/*
|--------------------------------------------------------------------------
| The project tasks repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to
| the selected company (ARCHITECTURE.md §9.10), that a write really stamps
| its actor (§9.3), and that the usage counts a deletion guard and a stage
| gate rely on really ignore every scope and include deleted rows (§9.14).
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->tasks = app(ProjectTaskRepository::class);
});

test('a project\'s tasks list newest first, with their assignee and member loaded', function () {
    $project = Project::factory()->for($this->company)->create();
    $first = ProjectTask::factory()->for($project)->create();
    $second = ProjectTask::factory()->for($project)->create();
    ProjectTask::factory()->for(Project::factory()->for($this->company)->create())->create();

    $list = $this->tasks->forProject($project);

    expect($list->pluck('id')->all())->toBe([$second->id, $first->id])
        ->and($list->first()->relationLoaded('assignee'))->toBeTrue()
        ->and($list->first()->relationLoaded('member'))->toBeTrue();
});

test('only the trashed tasks are listed when asked for', function () {
    $project = Project::factory()->for($this->company)->create();
    $active = ProjectTask::factory()->for($project)->create();
    $deleted = ProjectTask::factory()->for($project)->create();
    $deleted->delete();

    expect($this->tasks->forProject($project)->pluck('id')->all())->toBe([$active->id])
        ->and($this->tasks->forProject($project, trashed: true)->pluck('id')->all())->toBe([$deleted->id]);
});

test('another company\'s tasks are not seen', function () {
    $foreign = Project::factory()->for($this->other)->create();
    ProjectTask::factory()->for($foreign)->create();

    expect(ProjectTask::query()->count())->toBe(0);
});

test('created and updated rows take the project\'s company and the actor\'s stamp', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    $data = new ProjectTaskData('Lay the foundation', 'The slab', null, today()->addDays(5)->toDateString());

    $task = $this->tasks->create($project, $member, $data);

    expect($task->company_id)->toBe($this->company->id)
        ->and($task->project_member_id)->toBe($member->id)
        ->and($task->assignee_employee_id)->toBe($member->employee_id)
        ->and($task->stage)->toBe($project->stage)
        ->and($task->status)->toBe(ProjectTaskStatus::Pending)
        ->and($task->inserted_by)->toBe($this->user->id);

    $successor = ProjectMember::factory()->for($project)->create();
    $newData = new ProjectTaskData('Lay the slab', 'Poured concrete', 'Watch the weather', today()->addDays(8)->toDateString());

    $this->tasks->update($task, $successor, $newData);

    expect($task->refresh()->name)->toBe('Lay the slab')
        ->and($task->project_member_id)->toBe($successor->id)
        ->and($task->assignee_employee_id)->toBe($successor->employee_id)
        ->and($task->last_updated_by)->toBe($this->user->id);
});

test('a task is deleted, restored and permanently deleted', function () {
    $project = Project::factory()->for($this->company)->create();
    $task = ProjectTask::factory()->for($project)->create();

    $this->tasks->delete($task);
    expect($task->refresh()->trashed())->toBeTrue();

    $this->tasks->restore($task);
    expect($task->refresh()->trashed())->toBeFalse();

    $this->tasks->forceDelete($task);
    expect(ProjectTask::withoutGlobalScopes()->withTrashed()->whereKey($task->id)->exists())->toBeFalse();
});

test('a task\'s status is set directly, without going through fill', function () {
    $project = Project::factory()->for($this->company)->create();
    $task = ProjectTask::factory()->for($project)->create(['status' => ProjectTaskStatus::Pending]);

    $this->tasks->setStatus($task, ProjectTaskStatus::Submitted);

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Submitted);
});

test('a forward move is blocked by any open, non-completed task of a lower rank, whatever the scope', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Evaluation)->create();
    $blocking = ProjectTask::factory()->for($project)->create(['stage' => ProjectStage::Upcoming, 'status' => ProjectTaskStatus::Pending]);
    ProjectTask::factory()->for($project)->create(['stage' => ProjectStage::Upcoming, 'status' => ProjectTaskStatus::Completed]);
    ProjectTask::factory()->for($project)->create(['stage' => ProjectStage::Evaluation, 'status' => ProjectTaskStatus::Pending]);

    // A move into Evaluation (rank 2) is blocked only by an open task ranked
    // below it — Upcoming (rank 1) — not by one already at Evaluation's own rank.
    $open = $this->tasks->openBelowRank($project, ProjectStage::Evaluation->rank());

    expect($open->pluck('id')->all())->toBe([$blocking->id]);
});

test('the open count for a member ignores every scope', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    ProjectTask::factory()->for($project)->create(['project_member_id' => $member->id, 'assignee_employee_id' => $member->employee_id, 'status' => ProjectTaskStatus::Pending]);
    ProjectTask::factory()->for($project)->create(['project_member_id' => $member->id, 'assignee_employee_id' => $member->employee_id, 'status' => ProjectTaskStatus::Completed]);

    $this->actingAs($this->user);

    expect($this->tasks->openCountForMember($member->id))->toBe(1);
});

test('how many of a project\'s tasks fall outside given dates', function () {
    $project = Project::factory()->for($this->company)->create();
    ProjectTask::factory()->for($project)->create(['deadline' => '2027-01-01']);
    ProjectTask::factory()->for($project)->create(['deadline' => '2027-06-15']);
    ProjectTask::factory()->for($project)->create(['deadline' => '2027-12-31']);

    expect($this->tasks->countOutsideDates($project, '2027-02-01', '2027-11-01'))->toBe(2)
        ->and($this->tasks->countOutsideDates($project, null, null))->toBe(0)
        ->and($this->tasks->countOutsideDates($project, '2027-02-01', null))->toBe(1)
        ->and($this->tasks->countOutsideDates($project, null, '2027-11-01'))->toBe(1);
});

test('reassigning open tasks moves the live assignment and the durable record, but never a completed task', function () {
    $project = Project::factory()->for($this->company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    $successor = ProjectMember::factory()->for($project)->create();
    $open = ProjectTask::factory()->for($project)->create(['project_member_id' => $member->id, 'assignee_employee_id' => $member->employee_id, 'status' => ProjectTaskStatus::Pending]);
    $completed = ProjectTask::factory()->for($project)->create(['project_member_id' => $member->id, 'assignee_employee_id' => $member->employee_id, 'status' => ProjectTaskStatus::Completed]);

    $moved = $this->tasks->reassignOpen($member->id, $successor);

    expect($moved->pluck('id')->all())->toBe([$open->id])
        ->and($open->refresh()->project_member_id)->toBe($successor->id)
        ->and($open->assignee_employee_id)->toBe($successor->employee_id)
        ->and($completed->refresh()->project_member_id)->toBe($member->id);
});
