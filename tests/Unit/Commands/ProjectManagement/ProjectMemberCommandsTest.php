<?php

use App\Commands\ProjectManagement\AddProjectMembersCommand;
use App\Commands\ProjectManagement\ProjectTeamGuard;
use App\Commands\ProjectManagement\RemoveProjectMemberCommand;
use App\Commands\ProjectManagement\UpdateProjectMemberCommand;
use App\Data\ProjectManagement\ProjectMemberData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;

/*
|--------------------------------------------------------------------------
| A project's team rules, without a database
|--------------------------------------------------------------------------
|
| Each rule of the three team commands against a repository double (ARCHITECTURE.md
| §7). That the rules are reached over HTTP, and that the project's history gets
| its `members-changed` entry, is `tests/Feature/ProjectManagement/
| ProjectMemberTest.php`'s job; that the rows really are scoped and counted is the
| repository test's. A console write is not audited, so the real recorder here
| writes nothing.
|
*/

/**
 * An unsaved project standing in for a row, managed by employee 1.
 */
function teamProject(ProjectStage $stage = ProjectStage::Running): Project
{
    return (new Project)->forceFill(['id' => 1, 'company_id' => 1, 'stage' => $stage, 'manager_employee_id' => 1]);
}

/**
 * An unsaved member with the project and employee loaded, as a route-bound one is.
 */
function teamMember(Project $project, string $role = 'Developer'): ProjectMember
{
    $member = (new ProjectMember)->forceFill(['id' => 5, 'project_id' => $project->id, 'employee_id' => 9, 'role' => $role]);
    $member->setRelation('project', $project);
    $member->setRelation('employee', (new Employee)->forceFill(['id' => 9, 'name' => 'Rahim Uddin', 'employee_code' => 'E00009']));

    return $member;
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

test('a closed project\'s team is not changed or removed from', function (ProjectStage $closed) {
    $member = teamMember(teamProject($closed));

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('updateRole');
    $members->shouldNotReceive('delete');

    $update = (new UpdateProjectMemberCommand($members, teamGuard($members), new AuditRecorder))->handle($member, 'Lead');
    $remove = (new RemoveProjectMemberCommand($members, teamGuard($members), Mockery::mock(TenderDocumentRepository::class), new AuditRecorder))->handle($member);

    expect($update->ok)->toBeFalse()
        ->and($remove->ok)->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('a member is removed from an open project', function () {
    $member = teamMember(teamProject());

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('delete')->once()->with($member);

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn(0);

    expect((new RemoveProjectMemberCommand($members, teamGuard($members), $documents, new AuditRecorder))->handle($member)->ok)->toBeTrue();
});

test('a member responsible for tender documents is not removed, and the sentence counts them', function (int $count, string $sentence) {
    $member = teamMember(teamProject());

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldNotReceive('delete');

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('countForMember')->with(5)->andReturn($count);

    $result = (new RemoveProjectMemberCommand($members, teamGuard($members), $documents, new AuditRecorder))->handle($member);

    expect($result->ok)->toBeFalse()
        ->and($result->message)->toBe($sentence);
})->with([
    'one' => [1, 'Responsible for 1 tender document. Reassign it first.'],
    'several' => [3, 'Responsible for 3 tender documents. Reassign them first.'],
]);

test('a member is named in the history as who, employee ID and role', function () {
    expect(teamMember(teamProject(), 'QA Lead')->auditLabel())->toBe('Rahim Uddin (E00009) — QA Lead');
});
