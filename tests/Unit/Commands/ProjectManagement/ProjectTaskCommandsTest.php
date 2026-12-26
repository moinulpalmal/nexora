<?php

use App\Commands\ProjectManagement\AddProjectTaskCommentCommand;
use App\Commands\ProjectManagement\CreateProjectTaskCommand;
use App\Commands\ProjectManagement\DeleteProjectTaskCommand;
use App\Commands\ProjectManagement\DeleteProjectTaskCommentCommand;
use App\Commands\ProjectManagement\ForceDeleteProjectTaskCommand;
use App\Commands\ProjectManagement\ProjectTaskGuard;
use App\Commands\ProjectManagement\ReportProjectTaskCommand;
use App\Commands\ProjectManagement\RestoreProjectTaskCommand;
use App\Commands\ProjectManagement\ReviewProjectTaskCommand;
use App\Commands\ProjectManagement\UpdateProjectTaskCommand;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use App\Services\ProjectManagement\ProjectTaskNotifier;

/*
|--------------------------------------------------------------------------
| A project's tasks, without a database
|--------------------------------------------------------------------------
|
| Each rule of the task commands against repository and service doubles
| (ARCHITECTURE.md §7; owner, 2026-12-26). That the rules are reached over HTTP,
| and that the project's history gets its `tasks-changed` entries, is
| `tests/Feature/ProjectManagement/ProjectTaskTest.php`'s job; that the rows
| really are scoped and counted is the repository test's. Who is notified is
| `ProjectTaskNotificationsTest`'s, so the notifier here only stands in.
|
*/

function tProject(ProjectStage $stage = ProjectStage::Running, ?string $startDate = null, ?string $endDate = null): Project
{
    return (new Project)->forceFill([
        'id' => 1,
        'company_id' => 1,
        'stage' => $stage,
        'manager_employee_id' => 1,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
}

function tMember(Project $project, int $id = 5, int $employeeId = 9, RecordStatus $status = RecordStatus::Active): ProjectMember
{
    $member = (new ProjectMember)->forceFill([
        'id' => $id,
        'project_id' => $project->id,
        'employee_id' => $employeeId,
        'role' => 'Developer',
        'status' => $status,
    ]);
    $member->setRelation('employee', (new Employee)->forceFill(['id' => $employeeId, 'name' => 'Rahim Uddin', 'employee_code' => 'E00009']));

    return $member;
}

function tTask(Project $project, ProjectMember $member, string $deadline = '2027-06-10', ProjectTaskStatus $status = ProjectTaskStatus::Pending): ProjectTask
{
    $task = (new ProjectTask)->forceFill([
        'id' => 10,
        'project_id' => $project->id,
        'company_id' => 1,
        'project_member_id' => $member->id,
        'assignee_employee_id' => $member->employee_id,
        'name' => 'Lay the foundation',
        'deadline' => $deadline,
        'stage' => $project->stage,
        'status' => $status,
    ]);
    $task->setRelation('project', $project);
    $task->setRelation('member', $member);
    $task->setRelation('assignee', (new Employee)->forceFill(['id' => $member->employee_id, 'name' => 'Rahim Uddin', 'employee_code' => 'E00009']));

    return $task;
}

/**
 * An unsaved user standing in for a row, with its employee relation set
 * directly since there is no database to hold the link, as {@see userDouble()}
 * stands in for `hasRole()`.
 */
function tActor(int $employeeId, bool $superAdmin = false): User
{
    $user = new class extends User
    {
        public bool $superAdmin = false;

        public function hasRole($roles, ?string $guard = null): bool
        {
            return $this->superAdmin;
        }
    };

    $user->superAdmin = $superAdmin;
    $user->forceFill(['id' => $employeeId * 100]);
    $user->setRelation('employee', (new Employee)->forceFill(['id' => $employeeId]));

    return $user;
}

function tGuard(ProjectMemberRepository $members): ProjectTaskGuard
{
    return new ProjectTaskGuard($members);
}

function tNotifier(): ProjectTaskNotifier
{
    return Mockery::mock(ProjectTaskNotifier::class)->shouldIgnoreMissing();
}

/*
| Creating
*/

test('a task is created for an active member of an open project', function (ProjectStage $stage) {
    $project = tProject($stage);
    $member = tMember($project);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(5)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('create')->once()->with($project, $member, $data)->andReturn(tTask($project, $member, $data->deadline));

    $members = Mockery::mock(ProjectMemberRepository::class);

    $result = (new CreateProjectTaskCommand($tasks, tGuard($members), new AuditRecorder, tNotifier()))->handle($project, $member, $data);

    expect($result->ok)->toBeTrue();
})->with([ProjectStage::Upcoming, ProjectStage::Evaluation, ProjectStage::Running, ProjectStage::OnHold]);

test('no task is created on a closed project, and nothing is written', function (ProjectStage $closed) {
    $project = tProject($closed);
    $member = tMember($project);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(5)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('create');

    $result = (new CreateProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($project, $member, $data);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toContain('cannot be changed');
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('the assignee must be an active member of this project\'s team', function () {
    $project = tProject();
    $inactive = tMember($project, status: RecordStatus::Inactive);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(5)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('create');

    $result = (new CreateProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($project, $inactive, $data);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Choose an active member of this project\'s team.');
});

test('the deadline cannot be in the past', function () {
    $project = tProject();
    $member = tMember($project);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->subDay()->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('create');

    $result = (new CreateProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($project, $member, $data);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('The deadline cannot be in the past.');
});

test('the deadline cannot fall outside the project\'s own dates', function () {
    $project = tProject(ProjectStage::Running, today()->addDay()->toDateString(), today()->addDays(10)->toDateString());
    $member = tMember($project);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(20)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('create');

    $result = (new CreateProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($project, $member, $data);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toContain('end date');
});

/*
| Updating
*/

test('moving the deadline later without a reason is refused, and nothing is written', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member, today()->addDays(5)->toDateString());
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(10)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('update');
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('create');

    $result = (new UpdateProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, $member, $data, null);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Moving the deadline later needs a reason.');
});

test('moving the deadline later with a reason records it as an extension entry in the thread', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member, today()->addDays(5)->toDateString());
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(10)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('update')->once()->with($task, $member, $data);
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('create')->once()->with($task, ProjectTaskCommentKind::Extension, 'The client asked for more time.');

    $result = (new UpdateProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, $member, $data, 'The client asked for more time.');

    expect($result->ok)->toBeTrue();
});

test('moving the deadline earlier needs no reason, and nothing is written to the thread', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member, today()->addDays(10)->toDateString());
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(5)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('update')->once();
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('create');

    $result = (new UpdateProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, $member, $data, null);

    expect($result->ok)->toBeTrue();
});

test('a closed project\'s task cannot be updated', function (ProjectStage $closed) {
    $project = tProject($closed);
    $member = tMember($project);
    $task = tTask($project, $member);
    $data = new ProjectTaskData('Lay the foundation', null, null, today()->addDays(5)->toDateString());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('update');

    $result = (new UpdateProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, $member, $data, null);

    expect($result->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

/*
| Deleting and restoring
*/

test('a task is deleted on an open project', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('delete')->once()->with($task);

    $result = (new DeleteProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder))->handle($task);

    expect($result->ok)->toBeTrue();
});

test('a closed project\'s task cannot be deleted or restored', function (ProjectStage $closed) {
    $project = tProject($closed);
    $member = tMember($project);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('delete');
    $tasks->shouldNotReceive('restore');

    $delete = (new DeleteProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder))->handle($task);
    $restore = (new RestoreProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder))->handle($task);

    expect($delete->ok)->toBeFalse()
        ->and($restore->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('a task is restored on an open project', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('restore')->once()->with($task);

    $result = (new RestoreProjectTaskCommand($tasks, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder))->handle($task);

    expect($result->ok)->toBeTrue();
});

test('force deleting a task removes its comment files from disk', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member);
    $task->setRelation('comments', collect());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('forceDelete')->once()->with($task);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with([]);

    $result = (new ForceDeleteProjectTaskCommand($tasks, $storage, new AuditRecorder))->handle($task);

    expect($result->ok)->toBeTrue();
});

/*
| Reporting
*/

test('the assignee may file a report, moving the task to submitted', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('setStatus')->once()->with($task, ProjectTaskStatus::Submitted);
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('create')->once()->with($task, ProjectTaskCommentKind::Report, 'Done.')->andReturn(new ProjectTaskComment);

    $result = (new ReportProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), Mockery::mock(ProjectFileStorage::class), new AuditRecorder, tNotifier()))
        ->handle($task, 'Done.', [], tActor(9));

    expect($result->ok)->toBeTrue();
});

test('the manager may file a report on the assignee\'s behalf', function () {
    $project = tProject(); // manager_employee_id = 1
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('setStatus')->once();
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('create')->once()->andReturn(new ProjectTaskComment);

    $result = (new ReportProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), Mockery::mock(ProjectFileStorage::class), new AuditRecorder, tNotifier()))
        ->handle($task, 'Done on their behalf.', [], tActor(1));

    expect($result->ok)->toBeTrue();
});

test('someone who is neither the assignee nor the manager may not file a report', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('setStatus');

    $result = (new ReportProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), Mockery::mock(ProjectFileStorage::class), new AuditRecorder, tNotifier()))
        ->handle($task, 'Done.', [], tActor(99));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Only the assignee or the project manager can file this task\'s report.');
});

test('a report with neither a body nor a file is refused', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('setStatus');

    $result = (new ReportProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), Mockery::mock(ProjectFileStorage::class), new AuditRecorder, tNotifier()))
        ->handle($task, null, [], tActor(9));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Write something or attach a file.');
});

test('a report on a closed project is refused', function (ProjectStage $closed) {
    $project = tProject($closed);
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('setStatus');

    $result = (new ReportProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), Mockery::mock(ProjectFileStorage::class), new AuditRecorder, tNotifier()))
        ->handle($task, 'Done.', [], tActor(9));

    expect($result->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

/*
| Reviewing
*/

test('the manager accepts a report, completing the task', function () {
    $project = tProject(); // manager_employee_id = 1
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member, status: ProjectTaskStatus::Submitted);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('setStatus')->once()->with($task, ProjectTaskStatus::Completed);
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('create');

    $result = (new ReviewProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, true, null, tActor(1));

    expect($result->ok)->toBeTrue();
});

test('the manager returns a report with a reason, keeping it in the thread', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member, status: ProjectTaskStatus::Submitted);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('setStatus')->once()->with($task, ProjectTaskStatus::Returned);
    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('create')->once()->with($task, ProjectTaskCommentKind::Returned, 'Missing the photos.');

    $result = (new ReviewProjectTaskCommand($tasks, $comments, tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, false, 'Missing the photos.', tActor(1));

    expect($result->ok)->toBeTrue();
});

test('returning a report without a reason is refused', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member, status: ProjectTaskStatus::Submitted);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('setStatus');

    $result = (new ReviewProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, false, null, tActor(1));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('A returned task needs a reason.');
});

test('someone who is not the project manager may not review a report', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member, status: ProjectTaskStatus::Submitted);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('setStatus');

    $result = (new ReviewProjectTaskCommand($tasks, Mockery::mock(ProjectTaskCommentRepository::class), tGuard(Mockery::mock(ProjectMemberRepository::class)), new AuditRecorder, tNotifier()))
        ->handle($task, true, null, tActor(9));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Only the project manager can review this task.');
});

/*
| Commenting
*/

test('the manager or an active team member may comment', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->with($project)->andReturn([9]);

    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('create')->once()->with($task, ProjectTaskCommentKind::Comment, 'Looks good.')->andReturn(new ProjectTaskComment);

    $result = (new AddProjectTaskCommentCommand($comments, tGuard($members), Mockery::mock(ProjectFileStorage::class)))
        ->handle($task, 'Looks good.', [], tActor(9));

    expect($result->ok)->toBeTrue();
});

test('someone outside the team may not comment', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->with($project)->andReturn([9]);

    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('create');

    $result = (new AddProjectTaskCommentCommand($comments, tGuard($members), Mockery::mock(ProjectFileStorage::class)))
        ->handle($task, 'Looks good.', [], tActor(99));

    expect($result->ok)->toBeFalse();
});

test('an empty comment with no file is refused', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->with($project)->andReturn([9]);

    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('create');

    $result = (new AddProjectTaskCommentCommand($comments, tGuard($members), Mockery::mock(ProjectFileStorage::class)))
        ->handle($task, null, [], tActor(9));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Write something or attach a file.');
});

/*
| Deleting a comment
*/

test('only an ordinary comment can be deleted', function () {
    $comment = (new ProjectTaskComment)->forceFill(['id' => 1, 'kind' => ProjectTaskCommentKind::Report, 'body' => 'Done.']);

    $result = (new DeleteProjectTaskCommentCommand(Mockery::mock(ProjectTaskCommentRepository::class), Mockery::mock(ProjectFileStorage::class), new AuditRecorder))
        ->handle($comment, tActor(1));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Only a comment can be deleted.');
});

test('the author may delete their own comment, and the project manager may delete anyone\'s', function (Closure $makeActor) {
    $project = tProject(); // manager_employee_id = 1
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);
    $author = tActor(9);
    $comment = (new ProjectTaskComment)->forceFill(['id' => 1, 'kind' => ProjectTaskCommentKind::Comment, 'body' => 'Looks good.', 'inserted_by' => $author->id]);
    $comment->setRelation('task', $task);
    $comment->setRelation('files', collect());
    $comment->setRelation('insertedBy', $author);

    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldReceive('delete')->once()->with($comment);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with([]);

    $result = (new DeleteProjectTaskCommentCommand($comments, $storage, new AuditRecorder))->handle($comment, $makeActor($author));

    expect($result->ok)->toBeTrue();
})->with([
    'the author' => fn (User $author) => $author,
    'the manager' => fn () => tActor(1),
]);

test('someone who is neither the author nor the manager may not delete a comment', function () {
    $project = tProject();
    $member = tMember($project, employeeId: 9);
    $task = tTask($project, $member);
    $author = tActor(9);
    $comment = (new ProjectTaskComment)->forceFill(['id' => 1, 'kind' => ProjectTaskCommentKind::Comment, 'body' => 'Looks good.', 'inserted_by' => $author->id]);
    $comment->setRelation('task', $task);

    $comments = Mockery::mock(ProjectTaskCommentRepository::class);
    $comments->shouldNotReceive('delete');

    $result = (new DeleteProjectTaskCommentCommand($comments, Mockery::mock(ProjectFileStorage::class), new AuditRecorder))
        ->handle($comment, tActor(99));

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Only the author or the project manager can delete this comment.');
});

/*
| The audit label
*/

test('a task is named in the history by its name and due date', function () {
    $project = tProject();
    $member = tMember($project);
    $task = tTask($project, $member, '2027-03-15');

    expect($task->auditLabel())->toBe('Lay the foundation (due 2027-03-15)');
});
