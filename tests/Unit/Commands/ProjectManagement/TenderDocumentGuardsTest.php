<?php

use App\Commands\ProjectManagement\TenderDocumentGuard;
use App\Commands\ProjectManagement\TenderDocumentUploadGuard;
use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Role;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use Illuminate\Database\Eloquent\Collection;

/*
|--------------------------------------------------------------------------
| The tender-document rules, without a database
|--------------------------------------------------------------------------
|
| Each rule of the two guards against repository doubles (ARCHITECTURE.md §7).
| That the rules are reached over HTTP, and bind a super admin, is
| `tests/Feature/ProjectManagement/TenderDocumentTest.php`'s job.
|
*/

function tdProject(ProjectStage $stage = ProjectStage::Upcoming, ?string $submission = null): Project
{
    return (new Project)->forceFill([
        'id' => 1,
        'company_id' => 1,
        'stage' => $stage,
        'manager_employee_id' => 100,
        'tender_submission_at' => $submission,
    ]);
}

function tdData(string $name = 'Trade licence', string $deadline = '2027-01-10', ?int $memberId = null): TenderDocumentData
{
    return new TenderDocumentData($name, null, null, $deadline, $memberId);
}

/**
 * An unsaved document of the project, optionally with a responsible member
 * (id 5, employee 200).
 */
function tdDocument(Project $project, bool $assigned = false): TenderDocument
{
    $document = (new TenderDocument)->forceFill(['id' => 7, 'project_id' => $project->id, 'project_member_id' => $assigned ? 5 : null]);
    $document->setRelation('project', $project);

    if ($assigned) {
        $member = (new ProjectMember)->forceFill(['id' => 5, 'employee_id' => 200]);
        $member->setRelation('employee', (new Employee)->forceFill(['id' => 200, 'name' => 'Nadia Islam']));
        $document->setRelation('member', $member);
    } else {
        $document->setRelation('member', null);
    }

    return $document;
}

function tdUser(?int $employeeId, bool $superAdmin = false): User
{
    $user = (new User)->forceFill(['id' => 50]);
    $user->setRelation('employee', $employeeId === null ? null : (new Employee)->forceFill(['id' => $employeeId]));
    $user->setRelation('roles', new Collection($superAdmin ? [(new Role)->forceFill(['id' => 1, 'name' => Role::SUPER_ADMIN, 'guard_name' => 'web'])] : []));

    return $user;
}

/*
| The stage and the data
*/

test('tender documents are written only while the project is Upcoming', function (ProjectStage $stage, bool $blocked) {
    $guard = new TenderDocumentGuard(Mockery::mock(TenderDocumentRepository::class), Mockery::mock(ProjectMemberRepository::class));

    expect($guard->stageBlocker(tdProject($stage)) !== null)->toBe($blocked);
})->with([
    'Upcoming' => [ProjectStage::Upcoming, false],
    'Evaluation' => [ProjectStage::Evaluation, true],
    'Running' => [ProjectStage::Running, true],
    'On hold' => [ProjectStage::OnHold, true],
    'Completed' => [ProjectStage::Completed, true],
    'Cancelled' => [ProjectStage::Cancelled, true],
]);

test('the data rules: a free name, a member of the team and a deadline no later than the submission', function (string $name, string $deadline, ?int $memberId, ?string $submission, bool $nameTaken, ?string $expected) {
    $project = tdProject(submission: $submission);

    $documents = Mockery::mock(TenderDocumentRepository::class);
    $documents->shouldReceive('nameTaken')->with($project, $name, 7)->andReturn($nameTaken);

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('forProject')->with($project)->andReturn(new Collection([(new ProjectMember)->forceFill(['id' => 5])]));

    $blocker = (new TenderDocumentGuard($documents, $members))->dataBlocker($project, tdData($name, $deadline, $memberId), 7);

    $expected === null ? expect($blocker)->toBeNull() : expect($blocker)->toContain($expected);
})->with([
    'all fine' => ['Licence', '2027-01-10', 5, '2027-01-10 14:00:00', false, null],
    'no member, no submission date' => ['Licence', '2030-01-01', null, null, false, null],
    'a name the project has' => ['Licence', '2027-01-10', null, null, true, 'already has a tender document'],
    'a member of another team' => ['Licence', '2027-01-10', 6, null, false, 'member of this project'],
    'a deadline after the submission' => ['Licence', '2027-01-11', null, '2027-01-10 14:00:00', false, 'cannot be after the tender submission date (2027-01-10)'],
]);

/*
| Who may upload
*/

test('who may upload to an assigned document', function (?int $employeeId, bool $allowed) {
    $project = tdProject();
    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->andReturn([200, 300]);

    $guard = new TenderDocumentUploadGuard($members);
    $document = tdDocument($project, assigned: true);
    $user = tdUser($employeeId);

    expect($guard->allows($document, $user))->toBe($allowed)
        ->and($guard->blocker($document, $user) === null)->toBe($allowed);
})->with([
    'the responsible member' => [200, true],
    'the manager' => [100, true],
    'another member' => [300, false],
    'an outsider' => [400, false],
    'no employee' => [null, false],
]);

test('who may upload to a document nobody is responsible for', function (?int $employeeId, bool $allowed) {
    $project = tdProject();
    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->with($project)->andReturn([200, 300]);

    $guard = new TenderDocumentUploadGuard($members);

    expect($guard->allows(tdDocument($project), tdUser($employeeId)))->toBe($allowed);
})->with([
    'a member' => [300, true],
    'the manager' => [100, true],
    'an outsider' => [400, false],
    'no employee' => [null, false],
]);

test('a super admin may upload to any document, even with no employee and not on the team', function (bool $assigned) {
    $project = tdProject();
    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->andReturn([200]);

    $guard = new TenderDocumentUploadGuard($members);
    $document = tdDocument($project, assigned: $assigned);

    expect($guard->allows($document, tdUser(null, superAdmin: true)))->toBeTrue()
        ->and($guard->blocker($document, tdUser(400, superAdmin: true)))->toBeNull()
        ->and($guard->allows($document, tdUser(400)))->toBeFalse();
})->with(['assigned' => [true], 'unassigned' => [false]]);

test('nobody signed in is refused, and the sentence names who may', function () {
    $project = tdProject();
    $guard = new TenderDocumentUploadGuard(Mockery::mock(ProjectMemberRepository::class));

    expect($guard->allows(tdDocument($project), null))->toBeFalse()
        ->and($guard->blocker(tdDocument($project, assigned: true), null))->toContain('Nadia Islam')
        ->and($guard->blocker(tdDocument($project), null))->toContain('project manager or a member of the team');
});
