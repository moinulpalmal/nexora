<?php

use App\Models\Admin\Company;
use App\Models\Hrm\Department;
use App\Models\Hrm\Designation;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Repositories\Hrm\EmployeeRepository;

/*
|--------------------------------------------------------------------------
| The employees repository, against the database
|--------------------------------------------------------------------------
|
| The reads a screen makes are the selected company's (ARCHITECTURE.md §9.10);
| the counts another module's deletion guard makes are the whole database's
| (§9.14). Both are proved here, because a command unit test mocks them away.
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $user = userWithPermissions();
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($user);

    $this->department = Department::factory()->for($this->company)->create();
    $this->designation = Designation::factory()->create();

    $this->employees = app(EmployeeRepository::class);
});

test('the list is the selected company only', function () {
    Employee::factory()->for($this->company)->for($this->department)->for($this->designation)
        ->create(['employee_code' => 'EMP-1']);
    Employee::factory()->for($this->other)->for(Department::factory()->for($this->other))->for($this->designation)
        ->create(['employee_code' => 'EMP-2']);

    $page = $this->employees->paginateForList(
        ['sort' => 'employee_code', 'direction' => 'asc', 'per_page' => 10, 'filter' => []],
        trashed: false,
    );

    expect($page->pluck('employee_code')->all())->toBe(['EMP-1']);
});

test('an employee is created in the given company and linked to its account', function () {
    $employee = $this->employees->create($this->company->id, [
        'employee_code' => 'EMP-9',
        'name' => 'Rafiq Islam',
        'email' => 'rafiq@example.com',
        'department_id' => $this->department->id,
        'designation_id' => $this->designation->id,
        'status' => 'A',
    ]);

    $user = User::factory()->create();
    $this->employees->linkUser($employee, $user);

    expect($employee->company_id)->toBe($this->company->id)
        ->and($employee->inserted_by)->not->toBeNull()
        ->and($employee->fresh()?->user_id)->toBe($user->id);
});

test('the usage counts ignore every scope, deleted rows included', function () {
    Employee::factory()->for($this->other)->for(Department::factory()->for($this->other), 'department')
        ->for($this->designation)->create()->delete();

    expect($this->employees->countWithDesignation($this->designation->id))->toBe(1)
        ->and($this->employees->countInCompany($this->other->id))->toBe(1);
});

test('the bulk reads separate the Active tab from the Deleted one', function () {
    $kept = Employee::factory()->for($this->company)->for($this->department)->for($this->designation)->create();
    $gone = Employee::factory()->for($this->company)->for($this->department)->for($this->designation)->create();
    $gone->delete();

    expect($this->employees->activeByIds([$kept->id, $gone->id])->modelKeys())->toBe([$kept->id])
        ->and($this->employees->trashedByIds([$kept->id, $gone->id])->modelKeys())->toBe([$gone->id])
        ->and($this->employees->tabCounts())->toBe(['active' => 1, 'trashed' => 1]);
});
