<?php

use App\Data\Hrm\DepartmentData;
use App\Enums\RecordStatus;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Hrm\Department;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\DepartmentRepository;
use App\Repositories\Hrm\EmployeeRepository;

/*
|--------------------------------------------------------------------------
| The departments repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company (ARCHITECTURE.md §9.10), that a write really is audited and
| stamped (§9.3), and that a usage count really ignores every scope (§9.14).
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $user = userWithPermissions();
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($user);

    $this->departments = app(DepartmentRepository::class);
});

test('the list is the selected company only', function () {
    Department::factory()->for($this->company)->create(['code' => 'HR']);
    Department::factory()->for($this->other)->create(['code' => 'OTHER']);

    $page = $this->departments->paginateForList(
        ['sort' => 'code', 'direction' => 'asc', 'per_page' => 10, 'filter' => []],
        trashed: false,
    );

    expect($page->pluck('code')->all())->toBe(['HR']);
});

test('the list filters and sorts by the given state', function () {
    Department::factory()->for($this->company)->create(['code' => 'AAA', 'name' => 'Logistics']);
    Department::factory()->for($this->company)->create(['code' => 'BBB', 'name' => 'Logistics support']);
    Department::factory()->for($this->company)->create(['code' => 'CCC', 'name' => 'Finance']);

    $page = $this->departments->paginateForList(
        ['sort' => 'code', 'direction' => 'desc', 'per_page' => 10, 'filter' => ['name' => 'logistics']],
        trashed: false,
    );

    expect($page->pluck('code')->all())->toBe(['BBB', 'AAA']);
});

test('the deleted tab reads only soft-deleted departments', function () {
    Department::factory()->for($this->company)->create(['code' => 'LIVE']);
    Department::factory()->for($this->company)->trashed()->create(['code' => 'GONE']);

    $page = $this->departments->paginateForList(
        ['sort' => 'code', 'direction' => 'asc', 'per_page' => 10, 'filter' => []],
        trashed: true,
    );

    expect($page->pluck('code')->all())->toBe(['GONE']);
});

test('the tab counts are the selected company only', function () {
    Department::factory()->for($this->company)->count(2)->create();
    Department::factory()->for($this->company)->trashed()->create();
    Department::factory()->for($this->other)->count(5)->create();

    expect($this->departments->tabCounts())->toBe(['active' => 2, 'trashed' => 1]);
});

test('a bulk read never reaches another company\'s department', function () {
    $mine = Department::factory()->for($this->company)->create();
    $theirs = Department::factory()->for($this->other)->create();

    $found = $this->departments->activeByIds([$mine->id, $theirs->id]);

    expect($found->pluck('id')->all())->toBe([$mine->id]);
});

test('a create stamps the company it is given, and is audited', function () {
    // Console writes are not audited (§9.3), and the suite runs in the console.
    config(['audit.console' => true]);

    $department = $this->departments->create(
        $this->company->id,
        new DepartmentData('HR', 'Human Resources', RecordStatus::Active),
    );

    expect($department->company_id)->toBe($this->company->id)
        ->and($department->status)->toBe(RecordStatus::Active)
        ->and($department->inserted_by)->toBe(auth()->id())
        ->and(AuditLog::where('event', 'created')->where('auditable_type', 'department')->count())->toBe(1);
});

test('an update with no status leaves the stored one alone', function () {
    $department = Department::factory()->for($this->company)->create([
        'name' => 'Human Resources',
        'status' => RecordStatus::Inactive,
    ]);

    $this->departments->update($department, new DepartmentData('HR', 'People'));

    expect($department->fresh()->name)->toBe('People')
        ->and($department->fresh()->status)->toBe(RecordStatus::Inactive);
});

test('a usage count ignores the company scope and counts deleted employees', function () {
    // Another company's department, with a deleted employee in it: neither row
    // is visible to the actor, and both still block the delete.
    $department = Department::factory()->for($this->other)->create();
    Employee::factory()->for($this->other)->trashed()->create(['department_id' => $department->id]);

    expect(app(EmployeeRepository::class)->countInDepartment($department->id))->toBe(1);
});

test('departments are counted per company for the company guard', function () {
    Department::factory()->for($this->company)->count(2)->create();
    Department::factory()->for($this->other)->count(3)->create();

    expect($this->departments->countInCompany($this->other->id))->toBe(3);
});
