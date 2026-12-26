<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use App\Models\User;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Projects → Management → a project's tasks
|--------------------------------------------------------------------------
|
| One piece of work a project manager assigns to a team member, with a
| deadline (owner, 2026-12-26), written from the details page. Unlike the
| tender checklist and product list, a task may be written at every open
| stage, not only Upcoming. Everything is audited on the *project*
| (ARCHITECTURE.md §9.3), and a Completed or Cancelled project's tasks are
| read-only until it is reopened.
|
*/

/**
 * A signed-in user working in the company, holding the given task actions and
 * the right to see projects, optionally linked to an employee.
 *
 * @param  list<string>  $actions
 */
function taskActor(Company $company, array $actions = [], ?Employee $employee = null): User
{
    $user = userWithPermissions('projects.management.projects.view', ...array_map(fn (string $action): string => "projects.management.tasks.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    $employee?->forceFill(['user_id' => $user->id])->saveQuietly();

    return $user;
}

function taskRoute(ProjectStage $stage, string $verb, Project $project, ?ProjectTask $task = null): string
{
    return route("projects.management.{$stage->value}.tasks.{$verb}", array_filter([$project, $task]));
}

function taskCommentRoute(ProjectStage $stage, string $verb, Project $project, ProjectTask $task, ?ProjectTaskComment $comment = null): string
{
    return route("projects.management.{$stage->value}.tasks.comments.{$verb}", array_filter([$project, $task, $comment]));
}

function taskAudits(Project $project): Collection
{
    return AuditLog::where('event', 'tasks-changed')->where('auditable_type', 'project')->where('auditable_id', $project->id)->get();
}

beforeEach(function () {
    // Who is notified is ProjectTaskNotificationsTest's; here the notifier
    // only stands in.
    $this->app->instance(ProjectTaskNotifier::class, Mockery::mock(ProjectTaskNotifier::class)->shouldIgnoreMissing());

    $this->company = Company::factory()->create();
    $this->project = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $this->member = ProjectMember::factory()->for($this->project)->create();
});

/*
| Access
*/

test('each task write is refused without its own permission', function (string $method, string $verb, bool $needsTask) {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    $this->actingAs(taskActor($this->company))
        ->{$method}(taskRoute(ProjectStage::Running, $verb, $this->project, $needsTask ? $task : null))
        ->assertForbidden();
})->with([
    'create' => ['post', 'store', false],
    'update' => ['put', 'update', true],
    'delete' => ['delete', 'destroy', true],
    'report' => ['post', 'report', true],
    'review' => ['post', 'review', true],
]);

test('guests are sent to the login page', function () {
    $this->post(taskRoute(ProjectStage::Running, 'store', $this->project))->assertRedirect(route('login'));
});

test('the project-manager role may manage tasks and the viewer may not', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create()->assignRole('project-manager');
    $viewer = User::factory()->create()->assignRole('viewer');

    foreach (['create', 'update', 'delete', 'restore', 'force-delete', 'report', 'review'] as $action) {
        expect($manager->can("projects.management.tasks.{$action}"))->toBeTrue()
            ->and($viewer->can("projects.management.tasks.{$action}"))->toBeFalse();
    }
});

/*
| Creating
*/

test('a task is created for an active member, and the project\'s history says so', function () {
    $this->actingAs(taskActor($this->company, ['create']));
    config(['audit.console' => true]);

    $response = $this->post(taskRoute(ProjectStage::Running, 'store', $this->project), [
        'project_member_id' => $this->member->id,
        'name' => 'Lay the foundation',
        'description' => 'The slab',
        'deadline' => today()->addDays(5)->toDateString(),
    ]);

    assertToast($response, 'success');

    $task = ProjectTask::query()->sole();
    expect($task->name)->toBe('Lay the foundation')
        ->and($task->project_member_id)->toBe($this->member->id)
        ->and($task->assignee_employee_id)->toBe($this->member->employee_id)
        ->and($task->status)->toBe(ProjectTaskStatus::Pending)
        ->and($task->stage)->toBe(ProjectStage::Running);

    $audit = taskAudits($this->project)->sole();
    expect($audit->old_values)->toBe([])
        ->and($audit->new_values['task']['name'])->toBe('Lay the foundation');
});

test('the assignee must be an active member of this project\'s team', function () {
    $this->member->update(['status' => 'I']);

    $this->actingAs(taskActor($this->company, ['create']))
        ->post(taskRoute(ProjectStage::Running, 'store', $this->project), [
            'project_member_id' => $this->member->id,
            'name' => 'Lay the foundation',
            'deadline' => today()->addDays(5)->toDateString(),
        ])
        ->assertSessionHasErrors('project_member_id');

    expect(ProjectTask::query()->count())->toBe(0);
});

test('a name and a deadline are required', function () {
    $this->actingAs(taskActor($this->company, ['create']))
        ->post(taskRoute(ProjectStage::Running, 'store', $this->project), ['project_member_id' => $this->member->id])
        ->assertSessionHasErrors(['name', 'deadline']);
});

/*
| Updating and the extension reason
*/

test('a task is updated, audited before and after', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'name' => 'Lay the foundation', 'deadline' => today()->addDays(5)]);

    $this->actingAs(taskActor($this->company, ['update']));
    config(['audit.console' => true]);

    assertToast($this->put(taskRoute(ProjectStage::Running, 'update', $this->project, $task), [
        'project_member_id' => $this->member->id,
        'name' => 'Lay the slab',
        'deadline' => today()->addDays(5)->toDateString(),
    ]), 'success');

    expect($task->refresh()->name)->toBe('Lay the slab');

    $audit = taskAudits($this->project)->sole();
    expect($audit->old_values['task']['name'])->toBe('Lay the foundation')
        ->and($audit->new_values['task']['name'])->toBe('Lay the slab');
});

test('moving the deadline later without a reason is refused under the reason field, and nothing changes', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'deadline' => today()->addDays(5)]);

    $this->actingAs(taskActor($this->company, ['update']))
        ->put(taskRoute(ProjectStage::Running, 'update', $this->project, $task), [
            'project_member_id' => $this->member->id,
            'name' => $task->name,
            'deadline' => today()->addDays(10)->toDateString(),
        ])
        ->assertSessionHasErrors(['extension_reason' => 'Moving the deadline later needs a reason.']);

    expect($task->refresh()->deadline->toDateString())->toBe(today()->addDays(5)->toDateString());
});

test('a deadline the rules refuse is named by its field', function (Closure $deadline, string $message) {
    $this->project->forceFill(['start_date' => today()->addDays(2), 'end_date' => today()->addDays(30)])->saveQuietly();
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'deadline' => today()->addDays(10)]);
    $payload = ['project_member_id' => $this->member->id, 'name' => 'Lay the slab', 'deadline' => $deadline()];

    $this->actingAs(taskActor($this->company, ['create', 'update']));

    $this->post(taskRoute(ProjectStage::Running, 'store', $this->project), $payload)
        ->assertSessionHasErrors('deadline');
    expect(session('errors')->first('deadline'))->toStartWith($message);

    $this->put(taskRoute(ProjectStage::Running, 'update', $this->project, $task), $payload)
        ->assertSessionHasErrors('deadline');

    expect(ProjectTask::query()->sole()->name)->not->toBe('Lay the slab');
})->with([
    'in the past' => [fn () => today()->subDay()->toDateString(), 'The deadline cannot be in the past.'],
    'before the project starts' => [fn () => today()->addDay()->toDateString(), 'The deadline cannot be before the project\'s start date'],
    'after the project ends' => [fn () => today()->addDays(40)->toDateString(), 'The deadline cannot be after the project\'s end date'],
]);

test('a completed task takes no further report, not even from a super admin', function (bool $superAdmin) {
    $actor = $superAdmin ? superAdmin() : taskActor($this->company, ['report'], $this->member->employee);
    $actor->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'status' => ProjectTaskStatus::Completed]);

    $response = $this->actingAs($actor)
        ->post(taskRoute(ProjectStage::Running, 'report', $this->project, $task), ['body' => 'Again.']);

    assertToast($response, 'warning');
    $response->assertSessionHas('inertia.flash_data.toast.message', 'A completed task takes no further report.');
    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Completed)
        ->and(ProjectTaskComment::query()->count())->toBe(0);

    $this->get(route('projects.management.running.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tasks.0.can_report', false));
})->with(['the assignee' => [false], 'a super admin' => [true]]);

test('moving the deadline later with a reason keeps it as its own entry in the thread', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'deadline' => today()->addDays(5)]);

    assertToast($this->actingAs(taskActor($this->company, ['update']))
        ->put(taskRoute(ProjectStage::Running, 'update', $this->project, $task), [
            'project_member_id' => $this->member->id,
            'name' => $task->name,
            'deadline' => today()->addDays(10)->toDateString(),
            'extension_reason' => 'The client asked for more time.',
        ]), 'success');

    expect($task->refresh()->deadline->toDateString())->toBe(today()->addDays(10)->toDateString());

    $entry = ProjectTaskComment::query()->where('project_task_id', $task->id)->sole();
    expect($entry->kind)->toBe(ProjectTaskCommentKind::Extension)
        ->and($entry->body)->toBe('The client asked for more time.');
});

/*
| Deleting, restoring and force-deleting
*/

test('a task is deleted, restored and then permanently deleted', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    $this->actingAs(taskActor($this->company, ['delete', 'restore', 'force-delete']));

    assertToast($this->delete(taskRoute(ProjectStage::Running, 'destroy', $this->project, $task)), 'success');
    expect($task->refresh()->trashed())->toBeTrue();

    assertToast($this->put(taskRoute(ProjectStage::Running, 'restore', $this->project, $task)), 'success');
    expect($task->refresh()->trashed())->toBeFalse();

    $task->delete();
    assertToast($this->delete(taskRoute(ProjectStage::Running, 'force-delete', $this->project, $task)), 'success');
    expect(ProjectTask::withoutGlobalScopes()->withTrashed()->whereKey($task->id)->exists())->toBeFalse();
});

/*
| Reporting and reviewing
*/

test('the assignee files a report, and the manager accepts it', function () {
    $assigneeUser = taskActor($this->company, ['report'], $this->member->employee);
    $managerUser = taskActor($this->company, ['review'], $this->project->manager);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'status' => ProjectTaskStatus::Pending]);

    assertToast($this->actingAs($assigneeUser)
        ->post(taskRoute(ProjectStage::Running, 'report', $this->project, $task), ['body' => 'Foundation laid.']), 'success');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Submitted);

    assertToast($this->actingAs($managerUser)
        ->post(taskRoute(ProjectStage::Running, 'review', $this->project, $task), ['decision' => 'accept']), 'success');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Completed);
});

test('the manager returns a report with a reason, keeping the assignee able to report again', function () {
    $assigneeUser = taskActor($this->company, ['report'], $this->member->employee);
    $managerUser = taskActor($this->company, ['review'], $this->project->manager);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'status' => ProjectTaskStatus::Submitted]);

    assertToast($this->actingAs($managerUser)
        ->post(taskRoute(ProjectStage::Running, 'review', $this->project, $task), ['decision' => 'return', 'reason' => 'Missing the photos.']), 'success');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Returned);

    $entry = ProjectTaskComment::query()->where('project_task_id', $task->id)->where('kind', 'returned')->sole();
    expect($entry->body)->toBe('Missing the photos.');

    assertToast($this->actingAs($assigneeUser)
        ->post(taskRoute(ProjectStage::Running, 'report', $this->project, $task), ['body' => 'Added the photos.']), 'success');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Submitted);
});

test('returning a report without a reason is refused', function () {
    $managerUser = taskActor($this->company, ['review'], $this->project->manager);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id, 'status' => ProjectTaskStatus::Submitted]);

    assertToast($this->actingAs($managerUser)
        ->post(taskRoute(ProjectStage::Running, 'review', $this->project, $task), ['decision' => 'return']), 'warning');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Submitted);
});

test('someone who is neither the assignee nor the manager may not file a report', function () {
    $other = Employee::factory()->for($this->company)->create();
    $outsider = taskActor($this->company, ['report'], $other);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    assertToast($this->actingAs($outsider)
        ->post(taskRoute(ProjectStage::Running, 'report', $this->project, $task), ['body' => 'Done.']), 'warning');

    expect($task->refresh()->status)->toBe(ProjectTaskStatus::Pending);
});

/*
| Commenting
*/

test('a report and a comment may carry files, kept for the project\'s company', function (string $verb) {
    Storage::fake('local');
    $memberUser = taskActor($this->company, ['report'], $this->member->employee);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);
    $route = $verb === 'report'
        ? taskRoute(ProjectStage::Running, 'report', $this->project, $task)
        : taskCommentRoute(ProjectStage::Running, 'store', $this->project, $task);

    assertToast($this->actingAs($memberUser)->post($route, [
        'body' => 'See attached.',
        'files' => [UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf')],
    ]), 'success');

    $file = ProjectTaskCommentFile::query()->sole();
    expect($file->company_id)->toBe($this->company->id)
        ->and($file->original_name)->toBe('proof.pdf');
    Storage::disk('local')->assertExists($file->path);
})->with(['report', 'comment']);

test('an active team member may comment, and the thread is read on the details page', function () {
    $memberUser = taskActor($this->company, [], $this->member->employee);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    assertToast($this->actingAs($memberUser)
        ->post(taskCommentRoute(ProjectStage::Running, 'store', $this->project, $task), ['body' => 'Looks good.']), 'success');

    $comment = ProjectTaskComment::query()->sole();
    expect($comment->kind)->toBe(ProjectTaskCommentKind::Comment)
        ->and($comment->body)->toBe('Looks good.');

    $this->actingAs(taskActor($this->company, [], $this->project->manager))
        ->get(route('projects.management.running.show', $this->project))
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/show')
            ->has('tasks', 1)
            ->has('tasks.0.comments', 1)
            ->where('tasks.0.comments.0.body', 'Looks good.'));
});

test('someone outside the team may not comment', function () {
    $other = Employee::factory()->for($this->company)->create();
    $outsider = taskActor($this->company, [], $other);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    assertToast($this->actingAs($outsider)
        ->post(taskCommentRoute(ProjectStage::Running, 'store', $this->project, $task), ['body' => 'Looks good.']), 'warning');

    expect(ProjectTaskComment::query()->count())->toBe(0);
});

test('the comment author may delete their own entry, and the manager may delete anyone\'s, but no one may delete a report', function () {
    $memberUser = taskActor($this->company, [], $this->member->employee);
    $managerUser = taskActor($this->company, [], $this->project->manager);
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);

    $this->actingAs($memberUser)->post(taskCommentRoute(ProjectStage::Running, 'store', $this->project, $task), ['body' => 'Mine.']);
    $own = ProjectTaskComment::query()->sole();

    config(['audit.console' => true]);
    assertToast($this->actingAs($memberUser)
        ->delete(taskCommentRoute(ProjectStage::Running, 'destroy', $this->project, $task, $own)), 'success');
    expect(ProjectTaskComment::query()->whereKey($own->id)->exists())->toBeFalse();

    $report = ProjectTaskComment::factory()->for($task, 'task')->create(['kind' => ProjectTaskCommentKind::Report, 'body' => 'Done.']);
    assertToast($this->actingAs($managerUser)
        ->delete(taskCommentRoute(ProjectStage::Running, 'destroy', $this->project, $task, $report)), 'warning');
    expect(ProjectTaskComment::query()->whereKey($report->id)->exists())->toBeTrue();

    $audit = AuditLog::where('event', 'task-comment-deleted')->where('auditable_id', $this->project->id)->sole();
    expect($audit->new_values['body'])->toBe('Mine.');
});

/*
| A closed project's tasks are read-only
*/

test('a Completed or Cancelled project\'s tasks cannot be written to, by anyone', function (ProjectStage $closed) {
    $project = Project::factory()->for($this->company)->inStage($closed)->create();
    $member = ProjectMember::factory()->for($project)->create();
    $task = ProjectTask::factory()->for($project)->create(['project_member_id' => $member->id, 'assignee_employee_id' => $member->employee_id, 'stage' => $closed]);

    $actor = taskActor($this->company, ['create', 'update', 'delete', 'report', 'review'], $member->employee);
    $actor->companies()->syncWithoutDetaching($this->company);
    $this->actingAs($actor);

    assertToast($this->post(taskRoute($closed, 'store', $project), ['project_member_id' => $member->id, 'name' => 'X', 'deadline' => today()->addDay()->toDateString()]), 'warning');
    assertToast($this->put(taskRoute($closed, 'update', $project, $task), ['project_member_id' => $member->id, 'name' => 'Y', 'deadline' => today()->addDay()->toDateString()]), 'warning');
    assertToast($this->delete(taskRoute($closed, 'destroy', $project, $task)), 'warning');
    assertToast($this->post(taskRoute($closed, 'report', $project, $task), ['body' => 'Done.']), 'warning');

    expect(ProjectTask::query()->count())->toBe(1)
        ->and($task->fresh()->trashed())->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

/*
| Scoping
*/

test('a task write from a stale stage, another project or another company is a 404', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);
    $elsewhere = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $foreign = Project::factory()->create();

    $this->actingAs(taskActor($this->company, ['update', 'delete']));

    // This project is in Running; the page was rendered when it was Upcoming.
    $this->put(taskRoute(ProjectStage::Upcoming, 'update', $this->project, $task), ['project_member_id' => $this->member->id, 'name' => 'X', 'deadline' => today()->addDay()->toDateString()])
        ->assertNotFound();

    // A task that belongs to another project.
    $this->delete(taskRoute(ProjectStage::Running, 'destroy', $elsewhere, $task))->assertNotFound();

    // Another company's project entirely.
    $this->put(taskRoute(ProjectStage::Upcoming, 'update', $foreign, $task), ['project_member_id' => $this->member->id, 'name' => 'X', 'deadline' => today()->addDay()->toDateString()])
        ->assertNotFound();

    expect($task->fresh()->name)->not->toBe('X');
});

test('a comment scoped to another task is a 404', function () {
    $task = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);
    $otherTask = ProjectTask::factory()->for($this->project)->create(['project_member_id' => $this->member->id, 'assignee_employee_id' => $this->member->employee_id]);
    $comment = ProjectTaskComment::factory()->for($otherTask, 'task')->create();

    $this->actingAs(taskActor($this->company, [], $this->project->manager))
        ->delete(taskCommentRoute(ProjectStage::Running, 'destroy', $this->project, $task, $comment))
        ->assertNotFound();
});
