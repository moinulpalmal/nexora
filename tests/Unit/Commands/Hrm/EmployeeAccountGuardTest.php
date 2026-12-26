<?php

use App\Commands\Admin\UserGuards;
use App\Commands\Hrm\EmployeeAccountGuard;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| The employee account rule, without a database
|--------------------------------------------------------------------------
|
| An employee write must not close a sign-in account Admin would not let go of
| (ARCHITECTURE.md §9.1). The rule itself is Admin's, and this guard only
| defers to it — which is what these tests state, so the two screens can never
| disagree about it.
|
*/

/**
 * An unsaved employee with an unsaved account hung off it.
 */
function employeeDouble(?User $user, bool $deleted = false): Employee
{
    $employee = (new Employee)->forceFill(['id' => 1, 'employee_code' => 'EMP-1']);

    if ($user !== null && $deleted) {
        $user->forceFill(['deleted_at' => now()]);
    }

    $employee->setRelation('user', $user);

    return $employee;
}

/**
 * The actor's own account, so Admin's "not yourself" rule bites.
 */
function accountDouble(int $id, string $status = 'A'): User
{
    // No roles: the guard asks whether the account is a super admin's, and
    // there is no database to answer from.
    return (new User)->forceFill(['id' => $id, 'status' => $status])->setRelation('roles', collect());
}

test('a write that keeps the account open is never refused', function () {
    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    $guard = new EmployeeAccountGuard(new UserGuards($users));

    expect($guard->blocker(employeeDouble(accountDouble(2)), keepsAccountOpen: true))->toBeNull();
});

test('an employee with no account, or an already closed one, is never refused', function () {
    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    $guard = new EmployeeAccountGuard(new UserGuards($users));

    expect($guard->blocker(employeeDouble(null), false))->toBeNull()
        ->and($guard->blocker(employeeDouble(accountDouble(2, RecordStatus::Inactive->value)), false))->toBeNull();
});

test('closing your own account is refused, with Admin own sentence', function () {
    Auth::shouldReceive('id')->andReturn(7);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    $guard = new EmployeeAccountGuard(new UserGuards($users));

    expect($guard->blocker(employeeDouble(accountDouble(7)), false))
        ->toBe('You cannot deactivate your own account.');
});

test('closing the last active super admin account is refused', function () {
    Auth::shouldReceive('id')->andReturn(1);
    $account = accountDouble(2);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('isLastSuperAdmin')->once()->with($account)->andReturn(true);

    $guard = new EmployeeAccountGuard(new UserGuards($users));

    expect($guard->blocker(employeeDouble($account), false))
        ->toBe('This is the last active super admin and cannot be deactivated.');
});
