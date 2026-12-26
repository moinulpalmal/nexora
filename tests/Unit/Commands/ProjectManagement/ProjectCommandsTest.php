<?php

use App\Commands\Hrm\EmployeeDeletionGuard;
use App\Commands\ProjectManagement\BulkChangeProjectStageCommand;
use App\Commands\ProjectManagement\ChangeProjectStageCommand;
use App\Commands\ProjectManagement\ClientDeletionGuard;
use App\Commands\ProjectManagement\ProjectTaskGateGuard;
use App\Commands\ProjectManagement\ProjectTeamGuard;
use App\Commands\ProjectManagement\TenderTypeDeletionGuard;
use App\Commands\ProjectManagement\UpdateProjectCommand;
use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use Illuminate\Support\Collection;

/**
 * A gate guard whose repository double always reports no open tasks — the
 * tests here are about the stage and reopen rules, not the gate; the gate
 * has its own test file.
 */
function openGate(): ProjectTaskGateGuard
{
    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openBelowRank')->andReturn(new Collection);

    return new ProjectTaskGateGuard($tasks);
}

/*
|--------------------------------------------------------------------------
| The project rules, without a database
|--------------------------------------------------------------------------
|
| The point of the repository interfaces (ARCHITECTURE.md §7): each rule is
| proved here against a double, so the test states the rule and nothing else.
| That the rules are *reached* over HTTP is `tests/Feature/ProjectManagement/
| ProjectTest.php`'s job, and that the counts are right is the repository test's.
|
*/

/**
 * An unsaved project standing in for a row; nothing here touches the database.
 */
function projectDouble(ProjectStage $stage, int $id = 1, string $code = 'ACME-PRJ-2027-0001'): Project
{
    return (new Project)->forceFill(['id' => $id, 'code' => $code, 'stage' => $stage]);
}

function projectDataDouble(): ProjectData
{
    return new ProjectData('Name', 1, 1, ProjectBillingMethod::Milestone, 'BDT');
}

test('a project moves to any other stage', function (ProjectStage $from, ProjectStage $to) {
    $project = projectDouble($from);

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('changeStage')->once()->with($project, $to);

    $result = (new ChangeProjectStageCommand($projects, openGate()))->handle($project, $to, false);

    expect($result->ok)->toBeTrue();
})->with([
    'forward' => [ProjectStage::Upcoming, ProjectStage::Evaluation],
    'skipping ahead' => [ProjectStage::Upcoming, ProjectStage::Completed],
    'back' => [ProjectStage::Running, ProjectStage::Upcoming],
    'into a closed stage' => [ProjectStage::Running, ProjectStage::Cancelled],
]);

test('a project is not moved to the stage it is already in', function () {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('changeStage');

    $result = (new ChangeProjectStageCommand($projects, openGate()))->handle(projectDouble(ProjectStage::Running), ProjectStage::Running, true);

    expect($result->ok)->toBeFalse();
});

test('leaving a closed stage is a reopen and needs the permission', function (ProjectStage $closed) {
    $project = projectDouble($closed);

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('changeStage');

    $result = (new ChangeProjectStageCommand($projects, openGate()))->handle($project, ProjectStage::Running, false);

    expect($result->ok)->toBeFalse();

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('changeStage')->once()->with($project, ProjectStage::Running);

    expect((new ChangeProjectStageCommand($projects, openGate()))->handle($project, ProjectStage::Running, true)->ok)->toBeTrue();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('a bulk move puts each row to the single-row rule and reports the refused', function () {
    $closed = projectDouble(ProjectStage::Completed, 1, 'A-1');
    $open = projectDouble(ProjectStage::Running, 2, 'A-2');

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$closed, $open]));
    $projects->shouldReceive('changeStage')->once()->with($open, ProjectStage::OnHold);

    $result = (new BulkChangeProjectStageCommand($projects, new ChangeProjectStageCommand($projects, openGate())))
        ->handle([1, 2], ProjectStage::OnHold, false);

    expect($result->done)->toBe(1)
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('A-1:');
});

test('a closed project is not edited', function (ProjectStage $closed) {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('update');

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('countOutsideDates');

    $command = new UpdateProjectCommand($projects, new ProjectTeamGuard(Mockery::mock(ProjectMemberRepository::class)), $tasks);

    expect($command->handle(projectDouble($closed), projectDataDouble())->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('an open project is edited', function (ProjectStage $open) {
    $project = projectDouble($open);
    $data = projectDataDouble();

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('update')->once()->with($project, $data);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->andReturn([]);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('countOutsideDates')->with($project, null, null)->andReturn(0);

    expect((new UpdateProjectCommand($projects, new ProjectTeamGuard($members), $tasks))->handle($project, $data)->ok)->toBeTrue();
})->with([ProjectStage::Upcoming, ProjectStage::Evaluation, ProjectStage::Running, ProjectStage::OnHold]);

test('a member of the team is not made the manager', function () {
    $project = projectDouble(ProjectStage::Running);

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('update');

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->with($project)->andReturn([1, 9]);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldNotReceive('countOutsideDates');

    // `projectDataDouble()` names employee 1 as the manager.
    $result = (new UpdateProjectCommand($projects, new ProjectTeamGuard($members), $tasks))->handle($project, projectDataDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('This person is a member of the project. Remove them from the team first.');
});

test('a project whose dates would strand a task is not edited', function () {
    $project = projectDouble(ProjectStage::Running);
    $data = projectDataDouble();

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('update');

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->andReturn([]);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('countOutsideDates')->with($project, null, null)->andReturn(2);

    $result = (new UpdateProjectCommand($projects, new ProjectTeamGuard($members), $tasks))->handle($project, $data);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('2 tasks have a deadline outside these dates. Move them first.');
});

test('a client, tender type or employee in use by projects is blocked, and one in none is not', function (int $count, bool $blocked) {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('countForClient')->with(5)->andReturn($count);
    $projects->shouldReceive('countForTenderType')->with(6)->andReturn($count);
    $projects->shouldReceive('countManagedBy')->with(7)->andReturn($count);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('countForEmployee')->with(7)->andReturn(0);

    $client = (new Client)->forceFill(['id' => 5]);
    $tenderType = (new TenderType)->forceFill(['id' => 6]);
    $employee = (new Employee)->forceFill(['id' => 7]);

    expect((new ClientDeletionGuard($projects))->blocker($client) !== null)->toBe($blocked)
        ->and((new TenderTypeDeletionGuard($projects))->blocker($tenderType) !== null)->toBe($blocked)
        ->and((new EmployeeDeletionGuard($projects, $members))->blocker($employee) !== null)->toBe($blocked);
})->with([
    'unused' => [0, false],
    'one project' => [1, true],
    'several projects' => [3, true],
]);

test('the sentence counts the projects', function () {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('countForClient')->andReturn(1, 3);

    $guard = new ClientDeletionGuard($projects);
    $client = (new Client)->forceFill(['id' => 5]);

    expect($guard->blocker($client))->toContain('one project')
        ->and($guard->blocker($client))->toContain('3 projects');
});

test('an employee on a project team is blocked from deletion, and the sentence counts the teams', function (int $teams, ?string $sentence) {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('countManagedBy')->with(7)->andReturn(0);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('countForEmployee')->with(7)->andReturn($teams);

    $employee = (new Employee)->forceFill(['id' => 7]);

    expect((new EmployeeDeletionGuard($projects, $members))->blocker($employee))->toBe($sentence);
})->with([
    'on none' => [0, null],
    'on one' => [1, 'Is a member of one project team. Remove them from it first, or deactivate this employee instead.'],
    'on several' => [3, 'Is a member of 3 project teams. Remove them from those teams first, or deactivate this employee instead.'],
]);
