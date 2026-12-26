<?php

use App\Console\Commands\SendProjectTaskReminders;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Notifications\ProjectManagement\ProjectTaskAssigned;
use App\Notifications\ProjectManagement\ProjectTaskDeadlineReminder;
use App\Notifications\ProjectManagement\ProjectTaskReviewed;
use App\Notifications\ProjectManagement\ProjectTaskSubmitted;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Projects → Management → a project's tasks → notifications
|--------------------------------------------------------------------------
|
| Who hears about a project task, and how (owner, 2026-12-26): the assignee on
| being assigned or reviewed, the manager on a submitted report, and both on
| the daily deadline reminder — each only through an employee with an active
| sign-in account (ARCHITECTURE.md §9.7).
|
*/

/**
 * A project with a manager and one team member, both linked to active
 * accounts, and a task assigned to that member.
 *
 * @return array{project: Project, member: ProjectMember, memberUser: User, manager: User, task: ProjectTask}
 */
function ptSetup(array $taskOverrides = []): array
{
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();

    $manager = User::factory()->create();
    $project->manager->forceFill(['user_id' => $manager->id])->saveQuietly();

    $member = ProjectMember::factory()->for($project)->create();
    $memberUser = User::factory()->create();
    $member->employee->forceFill(['user_id' => $memberUser->id])->saveQuietly();

    $task = ProjectTask::factory()->for($project)->create([
        'project_member_id' => $member->id,
        'assignee_employee_id' => $member->employee_id,
        ...$taskOverrides,
    ]);

    return compact('project', 'member', 'memberUser', 'manager', 'task');
}

/*
| Assigned
*/

test('the assignee is told of an assignment, but not the one who made it', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->assigned($task, null);

    Notification::assertSentTo($memberUser, ProjectTaskAssigned::class);
    Notification::assertCount(1);
});

test('the assignee is not told when they made the change themselves', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->assigned($task, $memberUser);

    Notification::assertNothingSent();
});

test('nobody is told of an assignment when the task has no member', function () {
    Notification::fake();
    ['task' => $task] = ptSetup();
    $task->forceFill(['project_member_id' => null])->saveQuietly();

    app(ProjectTaskNotifier::class)->assigned($task->refresh(), null);

    Notification::assertNothingSent();
});

test('an assignee whose account is not active is not told of an assignment', function () {
    Notification::fake();
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $member = ProjectMember::factory()->for($project)->create();
    $memberUser = User::factory()->inactive()->create();
    $member->employee->forceFill(['user_id' => $memberUser->id])->saveQuietly();
    $task = ProjectTask::factory()->for($project)->create([
        'project_member_id' => $member->id,
        'assignee_employee_id' => $member->employee_id,
    ]);

    app(ProjectTaskNotifier::class)->assigned($task, null);

    Notification::assertNothingSent();
});

/*
| Submitted
*/

test('the manager is told a report was filed, unless they filed it themselves', function () {
    Notification::fake();
    ['manager' => $manager, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->submitted($task, null);

    Notification::assertSentTo($manager, ProjectTaskSubmitted::class);
});

test('the manager is not told when they filed their own report', function () {
    Notification::fake();
    ['manager' => $manager, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->submitted($task, $manager);

    Notification::assertNothingSent();
});

/*
| Reviewed
*/

test('the assignee is told their report was accepted', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->reviewed($task, true, null);

    Notification::assertSentTo($memberUser, ProjectTaskReviewed::class, function (ProjectTaskReviewed $notification) use ($memberUser) {
        return $notification->toArray($memberUser)['tone'] === 'success';
    });
});

test('the assignee is told their report was returned', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->reviewed($task, false, null);

    Notification::assertSentTo($memberUser, ProjectTaskReviewed::class, function (ProjectTaskReviewed $notification) use ($memberUser) {
        return $notification->toArray($memberUser)['tone'] === 'warning';
    });
});

test('the assignee is not told when they reviewed their own report', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'task' => $task] = ptSetup();

    app(ProjectTaskNotifier::class)->reviewed($task, true, $memberUser);

    Notification::assertNothingSent();
});

/*
| The daily reminder
*/

test('the reminder goes out three days before, on the day and every day overdue, and not in between', function (int $days, bool $reminded) {
    Notification::fake();
    ['manager' => $manager] = ptSetup(['deadline' => now()->addDays($days)->toDateString(), 'status' => ProjectTaskStatus::Pending]);

    $this->artisan(SendProjectTaskReminders::class)->assertSuccessful();

    $reminded
        ? Notification::assertSentTo($manager, ProjectTaskDeadlineReminder::class)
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

test('the reminder reaches the assignee as well as the manager, once each', function () {
    Notification::fake();
    ['memberUser' => $memberUser, 'manager' => $manager] = ptSetup(['deadline' => now()->toDateString(), 'status' => ProjectTaskStatus::Pending]);

    $this->artisan(SendProjectTaskReminders::class)->assertSuccessful();

    Notification::assertSentToTimes($memberUser, ProjectTaskDeadlineReminder::class, 1);
    Notification::assertSentToTimes($manager, ProjectTaskDeadlineReminder::class, 1);
});

test('the reminder stops once the task is completed or the project is deleted', function (Closure $stop) {
    Notification::fake();
    ['project' => $project, 'task' => $task] = ptSetup(['deadline' => now()->toDateString(), 'status' => ProjectTaskStatus::Pending]);
    $stop($project, $task);

    $this->artisan(SendProjectTaskReminders::class)->assertSuccessful();

    Notification::assertNothingSent();
})->with([
    'the task was completed' => [fn (Project $project, ProjectTask $task) => $task->forceFill(['status' => ProjectTaskStatus::Completed])->save()],
    'the task was soft-deleted' => [fn (Project $project, ProjectTask $task) => $task->delete()],
    'the project was deleted' => [fn (Project $project, ProjectTask $task) => $project->delete()],
]);

test('a manager whose account is not active is not reminded', function () {
    Notification::fake();
    $company = Company::factory()->create();
    $project = Project::factory()->for($company)->create();
    $manager = User::factory()->inactive()->create();
    $project->manager->forceFill(['user_id' => $manager->id])->saveQuietly();
    ProjectTask::factory()->for($project)->create(['deadline' => now()->toDateString(), 'status' => ProjectTaskStatus::Pending]);

    $this->artisan(SendProjectTaskReminders::class)->assertSuccessful();

    Notification::assertNothingSent();
});

test('the reminder is scheduled for 09:00 every day', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'project-tasks:send-reminders'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 9 * * *');
});
