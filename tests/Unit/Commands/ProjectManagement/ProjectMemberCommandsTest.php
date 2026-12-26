<?php

use App\Commands\ProjectManagement\ActivateProjectMemberCommand;
use App\Commands\ProjectManagement\AddProjectMembersCommand;
use App\Commands\ProjectManagement\DeactivateProjectMemberCommand;
use App\Commands\ProjectManagement\ProjectTeamGuard;
use App\Commands\ProjectManagement\UpdateProjectMemberCommand;
use App\Data\ProjectManagement\ProjectMemberData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use App\Services\ProjectManagement\TenderDocumentNotifier;

/*
|--------------------------------------------------------------------------
| A project's team rules, without a database
|--------------------------------------------------------------------------
|
| Each rule of the team commands against a repository double (ARCHITECTURE.md
| §7). That the rules are reached over HTTP, and that the project's history gets
| its `members-changed` entry, is `tests/Feature/ProjectManagement/
| ProjectMemberTest.php`'s job; that the rows really are scoped and counted is the
| repository test's. A console write is not audited, so the real recorder here
| writes nothing.
|
*/

function deactivationNotifier(): ProjectTaskNotifier
{
    return Mockery::mock(ProjectTaskNotifier::class)->shouldIgnoreMissing();
}

/**
 * An unsaved project standing in for a row, managed by employee 1.
 */
function deactivationDocumentNotifier(): TenderDocumentNotifier
{
    return Mockery::mock(TenderDocumentNotifier::class)->shouldIgnoreMissing();
}

function teamProject(ProjectStage $stage = ProjectStage::Running): Project
{
    return (new Project)->forceFill(['id' => 1, 'company_id' => 1, 'stage' => $stage, 'manager_employee_id' => 1]);
}

/**
 * An unsaved member with the project and employee loaded, as a route-bound one is.
 */
function teamMember(Project $project, string $role = 'Developer', RecordStatus $status = RecordStatus::Active): ProjectMember
{
    $member = (new ProjectMember)->forceFill(['id' => 5, 'project_id' => $project->id, 'employee_id' => 9, 'role' => $role, 'status' => $status]);
    $member->setRelation('project', $project);
    $member->setRelation('employee', (new Employee)->forceFill(['id' => 9, 'name' => 'Rahim Uddin', 'employee_code' => 'E00009']));

    return $member;
}

/**
 * An unsaved successor, another member of the same team.
 */
function teamSuccessor(Project $project, int $id = 6, RecordStatus $status = RecordStatus::Active): ProjectMember
{
    $successor = (new ProjectMember)->forceFill(['id' => $id, 'project_id' => $project->id, 'employee_id' => 10, 'role' => 'Developer', 'status' => $status]);
    $successor->setRelation('employee', (new Employee)->forceFill(['id' => 10, 'name' => 'Karim Sheikh', 'employee_code' => 'E00010']));

    return $successor;
}

function teamGuard(ProjectMemberRepository $members): ProjectTeamGuard
{
    return new ProjectTeamGuard($members);
}

test('members are added to an open project, all together', function (ProjectStage $stage) {
    $project = teamProject($stage);
    $rows = [new ProjectMemberData(9, 'Developer'), new ProjectMemberData(10, 'Designer')];

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('employeeIdsIn')->with($project)->andReturn([]);
    $members->shouldReceive('addMany')->once()->with($project, $rows)->andReturn([teamMember($project), teamMember($project)]);

    $result = (new AddProjectMembersCommand($members, teamGuard($members), new AuditRecorder))->handle($project, $rows);

    expect($result->ok)->toBeTrue()
        ->and($result->done)->toBe(2);
})->with([ProjectStage::Upcoming, ProjectStage::Evaluation, ProjectStage::Running, ProjectStage::OnHold]);

test('no one is added to a closed project, and nothing is written', function (ProjectStage $closed) {
    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('addMany');

    $result = (new AddProjectMembersCommand($members, teamGuard($members), new AuditRecorder))
        ->handle(teamProject($closed), [new ProjectMemberData(9, 'Developer')]);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toContain('cannot be changed');
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('rows that break a rule write nothing', function (array $rows, array $onTeam, string $message) {
    $project = teamProject();

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('employeeIdsIn')->andReturn($onTeam);
    $members->shouldNotReceive('addMany');

    $result = (new AddProjectMembersCommand($members, teamGuard($members), new AuditRecorder))->handle($project, $rows);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe($message);
})->with([
    'no rows' => [[], [], 'Choose at least one employee to add.'],
    'the same employee twice' => [[new ProjectMemberData(9, 'A'), new ProjectMemberData(9, 'B')], [], 'Each employee can be added once.'],
    'the project manager' => [[new ProjectMemberData(1, 'Lead')], [], 'The project manager leads the team and cannot also be a member.'],
    'someone already on the team' => [[new ProjectMemberData(9, 'Developer')], [9], 'Someone you chose is already on the team.'],
]);

test('a role is changed, and the same role is not written again', function (string $new, bool $written) {
    $project = teamProject();
    $member = teamMember($project, 'Developer');

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('updateRole')->times($written ? 1 : 0)->with($member, $new);

    $result = (new UpdateProjectMemberCommand($members, teamGuard($members), new AuditRecorder))->handle($member, $new);

    expect($result->ok)->toBeTrue();
})->with([
    'a new role' => ['Site Engineer', true],
    'the same role' => ['Developer', false],
]);

test('a closed project\'s team is not changed, deactivated or activated', function (ProjectStage $closed) {
    $member = teamMember(teamProject($closed));

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('updateRole');
    $members->shouldNotReceive('deactivate');
    $members->shouldNotReceive('activate');

    $update = (new UpdateProjectMemberCommand($members, teamGuard($members), new AuditRecorder))->handle($member, 'Lead');
    $deactivate = (new DeactivateProjectMemberCommand($members, teamGuard($members), Mockery::mock(ProjectTaskRepository::class), Mockery::mock(TenderDocumentRepository::class), new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, null);
    $activate = (new ActivateProjectMemberCommand($members, teamGuard($members), new AuditRecorder))->handle($member);

    expect($update->ok)->toBeFalse()
        ->and($deactivate->ok)->toBeFalse()
        ->and($activate->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('a member with no open work is deactivated without a successor', function () {
    $member = teamMember(teamProject());

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('deactivate')->once()->with($member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openCountForMember')->with(5)->andReturn(0);

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn(0);

    $result = (new DeactivateProjectMemberCommand($members, teamGuard($members), $tasks, $documents, new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, null);

    expect($result->ok)->toBeTrue();
});

test('deactivating a member with open work is refused without a successor, naming what transfers', function (int $openTasks, int $responsibleFor, string $sentence) {
    $project = teamProject();
    $member = teamMember($project);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('deactivate');
    $members->shouldReceive('otherActiveMembers')->with($project, 5)->andReturn(collect([teamSuccessor($project)]));

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openCountForMember')->with(5)->andReturn($openTasks);
    $tasks->shouldNotReceive('reassignOpen');

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn($responsibleFor);
    $documents->shouldNotReceive('reassignResponsibility');

    $result = (new DeactivateProjectMemberCommand($members, teamGuard($members), $tasks, $documents, new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, null);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe($sentence);
})->with([
    'open tasks only' => [2, 0, 'Choose who takes over 2 open tasks.'],
    'responsibility only' => [0, 1, 'Choose who takes over 1 tender document.'],
    'both' => [2, 1, 'Choose who takes over 2 open tasks and 1 tender document.'],
]);

test('deactivating is refused when there is no other active member to take over', function () {
    $project = teamProject();
    $member = teamMember($project);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('deactivate');
    $members->shouldReceive('otherActiveMembers')->with($project, 5)->andReturn(collect());

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openCountForMember')->with(5)->andReturn(1);

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn(0);

    $result = (new DeactivateProjectMemberCommand($members, teamGuard($members), $tasks, $documents, new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, null);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Add another active member to the team before deactivating this one.');
});

test('a successor outside the team, inactive or the member itself is refused', function (Closure $makeSuccessor) {
    $project = teamProject();
    $member = teamMember($project);
    $successor = $makeSuccessor($project, $member);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('deactivate');

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openCountForMember')->with(5)->andReturn(1);

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn(0);

    $result = (new DeactivateProjectMemberCommand($members, teamGuard($members), $tasks, $documents, new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, $successor);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe('Choose another active member of this project\'s team to take over.');
})->with([
    'the member themselves' => fn (Project $project, ProjectMember $member) => $member,
    'an inactive member' => fn (Project $project) => teamSuccessor($project, 6, RecordStatus::Inactive),
    'another project\'s member' => fn (Project $project) => teamSuccessor((new Project)->forceFill(['id' => 2]), 6),
]);

test('deactivating with a valid successor transfers the open tasks and the tender-document responsibility', function () {
    $project = teamProject();
    $member = teamMember($project);
    $successor = teamSuccessor($project);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('deactivate')->once()->with($member);

    $tasks = Mockery::mock(ProjectTaskRepository::class);
    $tasks->shouldReceive('openCountForMember')->with(5)->andReturn(2);
    $tasks->shouldReceive('reassignOpen')->once()->with(5, $successor)->andReturn(collect());

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn(1);
    $documents->shouldReceive('reassignResponsibility')->once()->with(5, 6)->andReturn(collect());

    $result = (new DeactivateProjectMemberCommand($members, teamGuard($members), $tasks, $documents, new AuditRecorder, deactivationNotifier(), deactivationDocumentNotifier()))->handle($member, $successor);

    expect($result->ok)->toBeTrue();
});

test('activating a deactivated member, and an already active one writes nothing', function (RecordStatus $status, bool $written) {
    $member = teamMember(teamProject(), status: $status);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activate')->times($written ? 1 : 0)->with($member);

    $result = (new ActivateProjectMemberCommand($members, teamGuard($members), new AuditRecorder))->handle($member);

    expect($result->ok)->toBeTrue();
})->with([
    'deactivated' => [RecordStatus::Inactive, true],
    'already active' => [RecordStatus::Active, false],
]);

test('a member is named in the history as who, employee ID and role', function () {
    expect(teamMember(teamProject(), 'QA Lead')->auditLabel())->toBe('Rahim Uddin (E00009) — QA Lead');
});
