<?php

use App\Commands\Hrm\EmployeeDeletionGuard;
use App\Commands\ProjectManagement\BulkChangeProjectStageCommand;
use App\Commands\ProjectManagement\ChangeProjectStageCommand;
use App\Commands\ProjectManagement\ClientDeletionGuard;
use App\Commands\ProjectManagement\TenderTypeDeletionGuard;
use App\Commands\ProjectManagement\UpdateProjectCommand;
use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\ProjectRepository;
use Illuminate\Support\Collection;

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

    $result = (new ChangeProjectStageCommand($projects))->handle($project, $to, false);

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

    $result = (new ChangeProjectStageCommand($projects))->handle(projectDouble(ProjectStage::Running), ProjectStage::Running, true);

    expect($result->ok)->toBeFalse();
});

test('leaving a closed stage is a reopen and needs the permission', function (ProjectStage $closed) {
    $project = projectDouble($closed);

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('changeStage');

    $result = (new ChangeProjectStageCommand($projects))->handle($project, ProjectStage::Running, false);

    expect($result->ok)->toBeFalse();

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('changeStage')->once()->with($project, ProjectStage::Running);

    expect((new ChangeProjectStageCommand($projects))->handle($project, ProjectStage::Running, true)->ok)->toBeTrue();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('a bulk move puts each row to the single-row rule and reports the refused', function () {
    $closed = projectDouble(ProjectStage::Completed, 1, 'A-1');
    $open = projectDouble(ProjectStage::Running, 2, 'A-2');

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$closed, $open]));
    $projects->shouldReceive('changeStage')->once()->with($open, ProjectStage::OnHold);

    $result = (new BulkChangeProjectStageCommand($projects, new ChangeProjectStageCommand($projects)))
        ->handle([1, 2], ProjectStage::OnHold, false);

    expect($result->done)->toBe(1)
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('A-1:');
});

test('a closed project is not edited', function (ProjectStage $closed) {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldNotReceive('update');

    expect((new UpdateProjectCommand($projects))->handle(projectDouble($closed), projectDataDouble())->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('an open project is edited', function (ProjectStage $open) {
    $project = projectDouble($open);
    $data = projectDataDouble();

    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('update')->once()->with($project, $data);

    expect((new UpdateProjectCommand($projects))->handle($project, $data)->ok)->toBeTrue();
})->with([ProjectStage::Upcoming, ProjectStage::Evaluation, ProjectStage::Running, ProjectStage::OnHold]);

test('a client, tender type or employee in use by projects is blocked, and one in none is not', function (int $count, bool $blocked) {
    $projects = Mockery::mock(ProjectRepository::class);
    $projects->shouldReceive('countForClient')->with(5)->andReturn($count);
    $projects->shouldReceive('countForTenderType')->with(6)->andReturn($count);
    $projects->shouldReceive('countManagedBy')->with(7)->andReturn($count);

    $client = (new Client)->forceFill(['id' => 5]);
    $tenderType = (new TenderType)->forceFill(['id' => 6]);
    $employee = (new Employee)->forceFill(['id' => 7]);

    expect((new ClientDeletionGuard($projects))->blocker($client) !== null)->toBe($blocked)
        ->and((new TenderTypeDeletionGuard($projects))->blocker($tenderType) !== null)->toBe($blocked)
        ->and((new EmployeeDeletionGuard($projects))->blocker($employee) !== null)->toBe($blocked);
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
