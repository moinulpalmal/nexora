<?php

use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Admin\Country;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use Database\Seeders\Admin\RolePermissionSeeder;

/*
|--------------------------------------------------------------------------
| Projects → Management → a project's team
|--------------------------------------------------------------------------
|
| Employees on a project under its manager (owner, 2026-12-23), written from the
| details page. Everything is the selected company's (ARCHITECTURE.md §9.10), the
| team is audited on the *project* (§9.3), a Completed or Cancelled project's
| team is read-only, and **a member is deactivated, never deleted** (owner,
| 2026-12-26) — their open tasks and tender-document responsibilities transfer
| to a chosen successor.
|
*/

const MEMBER_PERMISSIONS = ['create', 'update', 'deactivate', 'activate'];

/**
 * A user working in the company with the given team permissions, and the right to
 * see projects — the team is read on the details page.
 */
function teamActor(Company $company, string ...$actions): User
{
    $user = userWithPermissions('projects.management.projects.view', ...array_map(fn (string $action): string => "projects.management.members.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $user;
}

/**
 * A user who may edit and permanently delete projects, working in the company.
 */
function teamProjectActor(Company $company, string ...$actions): User
{
    $user = userWithPermissions(...array_map(fn (string $action): string => "projects.management.projects.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $user;
}

function teamPage(ProjectStage $stage, Project $project, string $verb = 'show'): string
{
    return route("projects.management.{$stage->value}.{$verb}", $project);
}

/**
 * A valid project edit payload for the company's own client and currency.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function teamProjectPayload(Company $company, array $overrides = []): array
{
    Country::factory()->create(['currency_code' => 'BDT']);

    return [
        'name' => 'Warehouse fit-out',
        'client_id' => Client::factory()->for($company)->create()->id,
        'manager_employee_id' => Employee::factory()->for($company)->create()->id,
        'billing_method' => ProjectBillingMethod::Milestone->value,
        'currency' => 'BDT',
        'status' => RecordStatus::Active->value,
        ...$overrides,
    ];
}

function memberRoute(ProjectStage $stage, string $verb, Project $project, ?ProjectMember $member = null): string
{
    return route("projects.management.{$stage->value}.members.{$verb}", array_filter([$project, $member]));
}

/**
 * @param  list<array{0: Employee, 1: string}>  $pairs
 * @return array{members: list<array{employee_id: int, role: string}>}
 */
function membersPayload(array $pairs): array
{
    return ['members' => array_map(fn (array $pair): array => ['employee_id' => $pair[0]->id, 'role' => $pair[1]], $pairs)];
}

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->project = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
});

/*
| Access
*/

test('each team write is refused without its own permission', function (string $method, string $verb, bool $needsMember) {
    $member = ProjectMember::factory()->for($this->project)->create();

    $this->actingAs(teamActor($this->company))
        ->{$method}(memberRoute(ProjectStage::Running, $verb, $this->project, $needsMember ? $member : null), ['role' => 'Lead'])
        ->assertForbidden();
})->with([
    'add' => ['post', 'store', false],
    'change role' => ['put', 'update', true],
    'deactivate' => ['patch', 'deactivate', true],
    'activate' => ['patch', 'activate', true],
]);

test('guests are sent to the login page', function () {
    $this->post(memberRoute(ProjectStage::Running, 'store', $this->project))->assertRedirect(route('login'));
});

test('the project-manager role may manage a team and the viewer may not', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create()->assignRole('project-manager');
    $viewer = User::factory()->create()->assignRole('viewer');

    foreach (MEMBER_PERMISSIONS as $action) {
        expect($manager->can("projects.management.members.{$action}"))->toBeTrue()
            ->and($viewer->can("projects.management.members.{$action}"))->toBeFalse();
    }
});

/*
| Adding
*/

test('several members are added at once, each with a role, and the project\'s history says so', function () {
    $first = Employee::factory()->for($this->company)->create(['name' => 'Rahim Uddin', 'employee_code' => 'E00014']);
    $second = Employee::factory()->for($this->company)->create(['name' => 'Nadia Islam', 'employee_code' => 'E00022']);

    $this->actingAs(teamActor($this->company, 'create'));
    config(['audit.console' => true]);

    $response = $this->post(memberRoute(ProjectStage::Running, 'store', $this->project), membersPayload([[$first, 'Senior Developer'], [$second, 'QA Lead']]));

    assertToast($response, 'success');
    $response->assertSessionHas('inertia.flash_data.toast.message', '2 members added to the team.');

    expect(ProjectMember::query()->where('project_id', $this->project->id)->count())->toBe(2)
        ->and(ProjectMember::query()->where('employee_id', $first->id)->sole()->role)->toBe('Senior Developer')
        ->and(ProjectMember::query()->where('employee_id', $second->id)->sole()->company_id)->toBe($this->company->id);

    $audit = AuditLog::where('event', 'members-changed')->where('auditable_type', 'project')->where('auditable_id', $this->project->id)->sole();

    expect($audit->old_values)->toBe([])
        ->and($audit->new_values['members'])->toBe([
            'Rahim Uddin (E00014) — Senior Developer',
            'Nadia Islam (E00022) — QA Lead',
        ]);
});

test('the role is tidied before it is saved', function () {
    $employee = Employee::factory()->for($this->company)->create();

    $this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $this->project), membersPayload([[$employee, "  Site   Engineer \n"]]));

    expect(ProjectMember::query()->sole()->role)->toBe('Site Engineer');
});

test('one refused row saves none of them', function () {
    $good = Employee::factory()->for($this->company)->create();
    $inactive = Employee::factory()->for($this->company)->inactive()->create();

    $response = $this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $this->project), membersPayload([[$good, 'Developer'], [$inactive, 'Designer']]));

    $response->assertSessionHasErrors('members.1.employee_id')
        ->assertSessionDoesntHaveErrors('members.0.employee_id');
    expect(ProjectMember::query()->count())->toBe(0);
});

test('a row the rules refuse is named by its field', function (Closure $payload, string $field) {
    $payload = $payload($this);
    $before = ProjectMember::query()->count();

    $this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $this->project), $payload)
        ->assertSessionHasErrors($field);

    expect(ProjectMember::query()->count())->toBe($before);
})->with([
    'no rows' => [fn () => ['members' => []], 'members'],
    'no role' => [fn ($t) => ['members' => [['employee_id' => Employee::factory()->for($t->company)->create()->id, 'role' => '']]], 'members.0.role'],
    'a role too long' => [fn ($t) => ['members' => [['employee_id' => Employee::factory()->for($t->company)->create()->id, 'role' => str_repeat('x', 101)]]], 'members.0.role'],
    'the project manager' => [fn ($t) => ['members' => [['employee_id' => $t->project->manager_employee_id, 'role' => 'Lead']]], 'members.0.employee_id'],
    'another company\'s employee' => [fn () => ['members' => [['employee_id' => Employee::factory()->create()->id, 'role' => 'Dev']]], 'members.0.employee_id'],
    'a deleted employee' => [fn ($t) => ['members' => [['employee_id' => tap(Employee::factory()->for($t->company)->create())->delete()->id, 'role' => 'Dev']]], 'members.0.employee_id'],
    'an employee named twice' => [function ($t) {
        $employee = Employee::factory()->for($t->company)->create();

        return ['members' => [['employee_id' => $employee->id, 'role' => 'A'], ['employee_id' => $employee->id, 'role' => 'B']]];
    }, 'members.0.employee_id'],
    'someone already on the team' => [function ($t) {
        $member = ProjectMember::factory()->for($t->project)->create();

        return ['members' => [['employee_id' => $member->employee_id, 'role' => 'Again']]];
    }, 'members.0.employee_id'],
]);

test('no more than fifty rows are taken at once', function () {
    $rows = array_fill(0, 51, ['employee_id' => 1, 'role' => 'Dev']);

    $this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $this->project), ['members' => $rows])
        ->assertSessionHasErrors('members');
});

/*
| Changing a role, deactivating and activating
*/

test('a role is changed, audited before and after, and saving the same one records nothing', function () {
    $member = ProjectMember::factory()->for($this->project)->create(['role' => 'Developer']);
    $member->employee->forceFill(['name' => 'Rahim Uddin', 'employee_code' => 'E00014'])->saveQuietly();

    $this->actingAs(teamActor($this->company, 'update'));
    config(['audit.console' => true]);

    assertToast($this->put(memberRoute(ProjectStage::Running, 'update', $this->project, $member), ['role' => 'Site Engineer']), 'success');

    expect($member->refresh()->role)->toBe('Site Engineer');

    $audit = AuditLog::where('event', 'members-changed')->where('auditable_id', $this->project->id)->sole();

    expect($audit->old_values['members'])->toBe(['Rahim Uddin (E00014) — Developer'])
        ->and($audit->new_values['members'])->toBe(['Rahim Uddin (E00014) — Site Engineer']);

    $this->put(memberRoute(ProjectStage::Running, 'update', $this->project, $member), ['role' => 'Site Engineer']);

    expect(AuditLog::where('event', 'members-changed')->count())->toBe(1);
});

test('a role is required', function () {
    $member = ProjectMember::factory()->for($this->project)->create();

    $this->actingAs(teamActor($this->company, 'update'))
        ->put(memberRoute(ProjectStage::Running, 'update', $this->project, $member), ['role' => ' '])
        ->assertSessionHasErrors('role');
});

test('a member with no open work is deactivated, and the project\'s history keeps who they were', function () {
    $member = ProjectMember::factory()->for($this->project)->create(['role' => 'Designer']);
    $label = $member->load('employee')->auditLabel();

    $this->actingAs(teamActor($this->company, 'deactivate'));
    config(['audit.console' => true]);

    assertToast($this->patch(memberRoute(ProjectStage::Running, 'deactivate', $this->project, $member)), 'success');

    expect($member->refresh()->isActive())->toBeFalse()
        ->and(ProjectMember::query()->count())->toBe(1);

    $audit = AuditLog::where('event', 'members-changed')->where('auditable_id', $this->project->id)->sole();

    expect($audit->old_values['members'])->toBe([$label])
        ->and($audit->new_values['members'][0])->toContain('deactivated');
});

test('a deactivated member cannot be added again, and is told to activate instead', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $employee = $member->employee;
    $member->update(['status' => RecordStatus::Inactive]);

    $this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $this->project), membersPayload([[$employee, 'Back again']]))
        ->assertSessionHasErrors('members.0.employee_id');

    expect(ProjectMember::query()->count())->toBe(1);
});

test('a deactivated member is activated again, and the history keeps who they were', function () {
    $member = ProjectMember::factory()->for($this->project)->create(['role' => 'Designer', 'status' => RecordStatus::Inactive]);
    $label = $member->load('employee')->auditLabel();

    $this->actingAs(teamActor($this->company, 'activate'));
    config(['audit.console' => true]);

    assertToast($this->patch(memberRoute(ProjectStage::Running, 'activate', $this->project, $member)), 'success');

    expect($member->refresh()->isActive())->toBeTrue();

    $audit = AuditLog::where('event', 'members-changed')->where('auditable_id', $this->project->id)->sole();
    expect($audit->new_values['members'])->toBe([$label]);
});

test('deactivating a member with open work needs a successor, and transfers the work to them', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $successor = ProjectMember::factory()->for($this->project)->create();
    $task = ProjectTask::factory()->for($this->project)->create([
        'project_member_id' => $member->id,
        'assignee_employee_id' => $member->employee_id,
    ]);

    $this->actingAs(teamActor($this->company, 'deactivate'));

    assertToast($this->patch(memberRoute(ProjectStage::Running, 'deactivate', $this->project, $member)), 'warning');
    expect($member->refresh()->isActive())->toBeTrue();

    assertToast($this->patch(memberRoute(ProjectStage::Running, 'deactivate', $this->project, $member), [
        'successor_member_id' => $successor->id,
    ]), 'success');

    expect($member->refresh()->isActive())->toBeFalse()
        ->and($task->refresh()->project_member_id)->toBe($successor->id)
        ->and($task->assignee_employee_id)->toBe($successor->employee_id);
});

/*
| A closed project's team is read-only
*/

test('the team of a Completed or Cancelled project cannot be changed, deactivated or activated, by anyone', function (ProjectStage $closed) {
    $project = Project::factory()->for($this->company)->inStage($closed)->create();
    $member = ProjectMember::factory()->for($project)->create(['role' => 'Developer', 'status' => RecordStatus::Inactive]);
    $employee = Employee::factory()->for($this->company)->create();

    foreach ([teamActor($this->company, ...MEMBER_PERMISSIONS), superAdmin()] as $actor) {
        $actor->companies()->syncWithoutDetaching($this->company);
        $actor->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
        $this->actingAs($actor);

        assertToast($this->post(memberRoute($closed, 'store', $project), membersPayload([[$employee, 'Dev']])), 'warning');
        assertToast($this->put(memberRoute($closed, 'update', $project, $member), ['role' => 'Lead']), 'warning');
        assertToast($this->patch(memberRoute($closed, 'activate', $project, $member)), 'warning');
        assertToast($this->patch(memberRoute($closed, 'deactivate', $project, $member)), 'warning');
    }

    expect(ProjectMember::query()->count())->toBe(1)
        ->and($member->refresh()->role)->toBe('Developer')
        ->and($member->isActive())->toBeFalse();
})->with([ProjectStage::Completed, ProjectStage::Cancelled]);

test('reopening a project opens its team again', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Completed)->create();
    $employee = Employee::factory()->for($this->company)->create();

    $project->forceFill(['stage' => ProjectStage::Running])->saveQuietly();

    assertToast($this->actingAs(teamActor($this->company, 'create'))
        ->post(memberRoute(ProjectStage::Running, 'store', $project), membersPayload([[$employee, 'Dev']])), 'success');
});

/*
| Scoping
*/

test('a team write from a stale stage, another project, another company or a deleted project is a 404', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $elsewhere = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $foreign = Project::factory()->create();
    $foreignMember = ProjectMember::factory()->for($foreign)->create();
    $deleted = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $deleted->delete();
    $employee = Employee::factory()->for($this->company)->create();

    $this->actingAs(teamActor($this->company, ...MEMBER_PERMISSIONS));

    // This project is in Running; the page was rendered when it was in Upcoming.
    $this->post(memberRoute(ProjectStage::Upcoming, 'store', $this->project), membersPayload([[$employee, 'Dev']]))->assertNotFound();
    $this->put(memberRoute(ProjectStage::Upcoming, 'update', $this->project, $member), ['role' => 'X'])->assertNotFound();
    $this->patch(memberRoute(ProjectStage::Upcoming, 'deactivate', $this->project, $member))->assertNotFound();

    // A member that belongs to another project.
    $this->put(memberRoute(ProjectStage::Running, 'update', $elsewhere, $member), ['role' => 'X'])->assertNotFound();
    $this->patch(memberRoute(ProjectStage::Running, 'deactivate', $elsewhere, $member))->assertNotFound();

    // Another company's project and member.
    $this->post(memberRoute(ProjectStage::Upcoming, 'store', $foreign), membersPayload([[$employee, 'Dev']]))->assertNotFound();
    $this->patch(memberRoute(ProjectStage::Running, 'deactivate', $this->project, $foreignMember))->assertNotFound();

    // A deleted project is read-only.
    $this->post(memberRoute(ProjectStage::Running, 'store', $deleted), membersPayload([[$employee, 'Dev']]))->assertNotFound();

    expect(ProjectMember::query()->withoutGlobalScopes()->count())->toBe(2);
});

/*
| The details page
*/

test('the details page lists the team, with official contacts only', function () {
    $employee = Employee::factory()->for($this->company)->create([
        'official_mobile_no' => '01700000001',
        'personal_mobile_no' => '01800000002',
        'monthly_salary' => '88888.00',
    ]);
    $member = ProjectMember::factory()->for($this->project)->create(['employee_id' => $employee->id, 'role' => 'Site Engineer']);

    $this->actingAs(teamActor($this->company))
        ->get(teamPage(ProjectStage::Running, $this->project))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/show')
            ->has('members', 1)
            ->where('members.0', [
                'id' => $member->id,
                'employee_id' => $employee->id,
                'name' => $employee->name,
                'employee_code' => $employee->employee_code,
                'designation' => $employee->designation->name,
                'role' => 'Site Engineer',
                'phone' => '01700000001',
                'email' => $employee->email,
                'status' => RecordStatus::Active->value,
                'member_status' => RecordStatus::Active->value,
                'deleted' => false,
            ]),
        );
});

test('the employees offered are the active ones without the manager or the team, and only to someone who may add', function () {
    $onTeam = ProjectMember::factory()->for($this->project)->create();
    $free = Employee::factory()->for($this->company)->create(['name' => 'Free Person']);
    Employee::factory()->for($this->company)->inactive()->create();
    Employee::factory()->create();

    $this->actingAs(teamActor($this->company, 'create'))
        ->get(teamPage(ProjectStage::Running, $this->project))
        ->assertInertia(fn ($page) => $page
            ->has('memberOptions', 1)
            ->where('memberOptions.0.value', $free->id)
            ->where('memberOptions.0.designation', $free->designation->name),
        );

    expect($onTeam->employee_id)->not->toBe($free->id);

    $this->actingAs(teamActor($this->company))
        ->get(teamPage(ProjectStage::Running, $this->project))
        ->assertInertia(fn ($page) => $page->has('memberOptions', 0));
});

test('no one is offered for a closed or deleted project', function () {
    Employee::factory()->for($this->company)->create();
    $closed = Project::factory()->for($this->company)->inStage(ProjectStage::Completed)->create();
    $deleted = Project::factory()->for($this->company)->inStage(ProjectStage::Running)->create();
    $deleted->delete();

    $this->actingAs(teamActor($this->company, 'create'));

    $this->get(teamPage(ProjectStage::Completed, $closed))->assertInertia(fn ($page) => $page->has('memberOptions', 0));
    $this->get(teamPage(ProjectStage::Running, $deleted))->assertInertia(fn ($page) => $page->has('memberOptions', 0));
});

/*
| The manager and the team
*/

test('someone actively on the team cannot be made the manager, and the field says so', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $payload = teamProjectPayload($this->company, [
        'client_id' => $this->project->client_id,
        'manager_employee_id' => $member->employee_id,
    ]);

    $this->actingAs(teamProjectActor($this->company, 'update'))
        ->put(teamPage(ProjectStage::Running, $this->project, 'update'), $payload)
        ->assertSessionHasErrors(['manager_employee_id' => 'This person is a member of the project. Remove them from the team first.']);

    expect($this->project->refresh()->manager_employee_id)->not->toBe($member->employee_id);
});

test('a deactivated member of the team can be made the manager', function () {
    $member = ProjectMember::factory()->for($this->project)->create(['status' => RecordStatus::Inactive]);
    $payload = teamProjectPayload($this->company, [
        'client_id' => $this->project->client_id,
        'manager_employee_id' => $member->employee_id,
    ]);

    assertToast($this->actingAs(teamProjectActor($this->company, 'update'))
        ->put(teamPage(ProjectStage::Running, $this->project, 'update'), $payload), 'success');

    expect($this->project->refresh()->manager_employee_id)->toBe($member->employee_id);
});

test('a manager who is not on the team can be changed to', function () {
    $other = Employee::factory()->for($this->company)->create();
    $payload = teamProjectPayload($this->company, ['client_id' => $this->project->client_id, 'manager_employee_id' => $other->id]);

    assertToast($this->actingAs(teamProjectActor($this->company, 'update'))
        ->put(teamPage(ProjectStage::Running, $this->project, 'update'), $payload), 'success');

    expect($this->project->refresh()->manager_employee_id)->toBe($other->id);
});

/*
| An employee on a team, and a project that goes
*/

test('an employee actively on a team cannot be deleted until deactivated from every team', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $employee = $member->employee;
    $actor = userWithPermissions('hrm.employees.delete', 'hrm.employees.force-delete');
    $actor->companies()->attach($this->company);
    $actor->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($actor);

    $response = $this->delete(route('hrm.employees.destroy', $employee));
    assertToast($response, 'warning');
    $response->assertSessionHas('inertia.flash_data.toast.message', 'Is a member of one project team. Remove them from it first, or deactivate this employee instead.');
    expect($employee->fresh()->trashed())->toBeFalse();

    $member->update(['status' => RecordStatus::Inactive]);

    assertToast($this->delete(route('hrm.employees.destroy', $employee)), 'success');
    expect($employee->fresh()->trashed())->toBeTrue();
});

test('deleting a project for good takes its team with it and its history names them', function () {
    $member = ProjectMember::factory()->for($this->project)->create(['role' => 'Developer']);
    $label = $member->load('employee')->auditLabel();
    $this->project->delete();

    $actor = teamProjectActor($this->company, 'force-delete');
    $this->actingAs($actor);
    config(['audit.console' => true]);

    assertToast($this->delete(teamPage(ProjectStage::Running, $this->project, 'force-delete')), 'success');

    expect(ProjectMember::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(AuditLog::where('event', 'force-deleted')->where('auditable_type', 'project')->sole()->old_values['members'])->toBe([$label]);
});
