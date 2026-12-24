<?php

use App\Commands\Hrm\BulkDeleteDepartmentsCommand;
use App\Commands\Hrm\DeleteDepartmentCommand;
use App\Commands\Hrm\DepartmentDeletionGuard;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Support\Collection;

/*
|--------------------------------------------------------------------------
| Deleting a department — the guard, without a database
|--------------------------------------------------------------------------
|
| The point of the repository interfaces (ARCHITECTURE.md §7): the rule that
| refuses a delete while employees are in the department is proved here against
| doubles, so the test states the rule and nothing else. That the rule is
| *reached* over HTTP is `tests/Feature/Hrm/DepartmentTest.php`'s job, and that
| the counts are right is the repository test's.
|
*/

/**
 * An unsaved department standing in for a row; nothing here touches the
 * database.
 */
function departmentDouble(int $id = 1, string $code = 'HR'): Department
{
    return (new Department)->forceFill(['id' => $id, 'code' => $code]);
}

test('a department with no employees is deleted', function () {
    $department = departmentDouble();

    $employees = Mockery::mock(EmployeeRepository::class);
    $employees->shouldReceive('countInDepartment')->once()->with(1)->andReturn(0);

    $departments = Mockery::mock(DepartmentRepository::class);
    $departments->shouldReceive('delete')->once()->with($department);

    $result = (new DeleteDepartmentCommand($departments, new DepartmentDeletionGuard($employees)))
        ->handle($department);

    expect($result->ok)->toBeTrue()
        ->and($result->message)->toBeNull();
});

test('a department with employees is refused, and nothing is written', function () {
    $employees = Mockery::mock(EmployeeRepository::class);
    $employees->shouldReceive('countInDepartment')->once()->andReturn(3);

    $departments = Mockery::mock(DepartmentRepository::class);
    $departments->shouldNotReceive('delete');

    $result = (new DeleteDepartmentCommand($departments, new DepartmentDeletionGuard($employees)))
        ->handle(departmentDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toContain('Used by 3 employees');
});

test('the refusal names one employee in the singular', function () {
    $employees = Mockery::mock(EmployeeRepository::class);
    $employees->shouldReceive('countInDepartment')->once()->andReturn(1);

    $departments = Mockery::mock(DepartmentRepository::class);
    $departments->shouldNotReceive('delete');

    $result = (new DeleteDepartmentCommand($departments, new DepartmentDeletionGuard($employees)))
        ->handle(departmentDouble());

    expect($result->message)->toContain('Used by one employee');
});

/*
| Bulk — each row goes through the single-row command, so each is guarded
*/

test('a bulk delete writes the rows it may and names the rest by code', function () {
    $free = departmentDouble(1, 'HR');
    $busy = departmentDouble(2, 'PROD');

    $employees = Mockery::mock(EmployeeRepository::class);
    $employees->shouldReceive('countInDepartment')->with(1)->andReturn(0);
    $employees->shouldReceive('countInDepartment')->with(2)->andReturn(2);

    $departments = Mockery::mock(DepartmentRepository::class);
    $departments->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$free, $busy]));
    $departments->shouldReceive('delete')->once()->with($free);
    $departments->shouldNotReceive('delete')->with($busy);

    $guard = new DepartmentDeletionGuard($employees);
    $result = (new BulkDeleteDepartmentsCommand($departments, new DeleteDepartmentCommand($departments, $guard)))
        ->handle([1, 2]);

    expect($result->done)->toBe(1)
        ->and($result->type)->toBe('warning')
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('PROD: ');
});

test('a bulk delete that writes every row is a plain success', function () {
    $department = departmentDouble();

    $employees = Mockery::mock(EmployeeRepository::class);
    $employees->shouldReceive('countInDepartment')->andReturn(0);

    $departments = Mockery::mock(DepartmentRepository::class);
    $departments->shouldReceive('activeByIds')->once()->andReturn(new Collection([$department]));
    $departments->shouldReceive('delete')->once();

    $guard = new DepartmentDeletionGuard($employees);
    $result = (new BulkDeleteDepartmentsCommand($departments, new DeleteDepartmentCommand($departments, $guard)))
        ->handle([1]);

    expect($result->done)->toBe(1)
        ->and($result->refused)->toBe([])
        ->and($result->type)->toBe('success');
});
