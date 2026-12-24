<?php

use App\Commands\Admin\DeleteUserCommand;
use App\Commands\Admin\UserGuards;
use App\Enums\RecordStatus;
use App\Models\Admin\Role;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| The user self-protection rules, without a database
|--------------------------------------------------------------------------
|
| The four rules of ARCHITECTURE.md §9.1 stated on their own, against a doubled
| repository: not yourself, and not the last active super admin. That they are
| *reached* over HTTP is `tests/Feature/Admin/UserTest.php`'s job.
|
| Every refusal here is an `error`, not a `warning`: no work the actor can do
| lifts these rules (§8.8).
|
*/

/**
 * An unsaved user standing in for a row. `$roles` is what `hasRole()` will
 * answer, since there is no database to hold the pivot.
 *
 * @param  list<string>  $roles
 */
function userDouble(int $id = 1, array $roles = []): User
{
    $user = new class extends User
    {
        /** @var list<string> */
        public array $heldRoles = [];

        public function hasRole($roles, ?string $guard = null): bool
        {
            return in_array($roles, $this->heldRoles, true);
        }
    };

    $user->heldRoles = $roles;

    return $user->forceFill(['id' => $id, 'status' => RecordStatus::Active->value]);
}

test('you cannot deactivate, or delete, your own account', function () {
    $user = userDouble();
    Auth::shouldReceive('id')->andReturn(1);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    $guards = new UserGuards($users);

    expect($guards->refuseStatus($user, RecordStatus::Inactive)?->message)
        ->toBe('You cannot deactivate your own account.')
        ->and($guards->refuseDelete($user)?->type)->toBe('error');
});

test('activating is never refused', function () {
    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    expect((new UserGuards($users))->refuseStatus(userDouble(), RecordStatus::Active))->toBeNull();
});

test('the last active super admin cannot be deleted, and nothing is written', function () {
    $user = userDouble(2);
    Auth::shouldReceive('id')->andReturn(1);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('isLastSuperAdmin')->once()->with($user)->andReturn(true);
    $users->shouldNotReceive('delete');

    $result = (new DeleteUserCommand($users, new UserGuards($users)))->handle($user);

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('error')
        ->and($result->message)->toBe('This is the last active super admin. Grant the role to someone else first.');
});

test('a user nothing protects is deleted', function () {
    $user = userDouble(2);
    Auth::shouldReceive('id')->andReturn(1);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('isLastSuperAdmin')->once()->andReturn(false);
    $users->shouldReceive('delete')->once()->with($user);

    expect((new DeleteUserCommand($users, new UserGuards($users)))->handle($user)->ok)->toBeTrue();
});

test('nobody changes their own roles or companies', function () {
    $user = userDouble();
    Auth::shouldReceive('id')->andReturn(1);

    $guards = new UserGuards(Mockery::mock(UserRepository::class));

    expect($guards->refuseRoles($user, [Role::SUPER_ADMIN])?->message)
        ->toBe('You cannot change your own roles. Ask another administrator.')
        ->and($guards->refuseCompanies($user)?->message)
        ->toBe('You cannot change your own companies. Ask another administrator.');
});

test('only a super admin may revoke the super-admin role', function () {
    $user = userDouble(2, [Role::SUPER_ADMIN]);
    Auth::shouldReceive('id')->andReturn(1);
    Auth::shouldReceive('user')->andReturn(userDouble(1));

    $users = Mockery::mock(UserRepository::class);
    $users->shouldNotReceive('isLastSuperAdmin');

    $refusal = (new UserGuards($users))->refuseRoles($user, ['admin']);

    expect($refusal?->message)->toBe('Only a super admin may revoke the super-admin role.')
        ->and($refusal?->type)->toBe('error');
});

test('a super admin may revoke the role, but not from the last active holder', function () {
    $user = userDouble(2, [Role::SUPER_ADMIN]);
    Auth::shouldReceive('id')->andReturn(1);
    Auth::shouldReceive('user')->andReturn(userDouble(1, [Role::SUPER_ADMIN]));

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('isLastSuperAdmin')->once()->with($user)->andReturn(true);

    expect((new UserGuards($users))->refuseRoles($user, ['admin'])?->message)
        ->toBe('This is the last active super admin. Grant the role to someone else first.');
});
