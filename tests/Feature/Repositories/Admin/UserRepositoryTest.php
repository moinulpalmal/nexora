<?php

use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Admin\Role;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/*
|--------------------------------------------------------------------------
| The users repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a new account really is written
| with a temporary password and audited (ARCHITECTURE.md §9.2, §9.3), that
| "the last active super admin" really counts only accounts that can sign in,
| and that a deleted row still reserves its username (§9.6).
|
*/

beforeEach(function () {
    $this->users = app(UserRepository::class);
});

test('a new account must change its password, and is audited', function () {
    config(['audit.console' => true]);

    $user = $this->users->create(new UserData(
        name: 'Rahim Uddin',
        username: 'rahim',
        email: 'rahim@example.com',
        status: RecordStatus::Active,
    ), 'temporary-password');

    expect($user->must_change_password)->toBeTrue()
        ->and($user->password)->not->toBe('temporary-password')
        ->and(AuditLog::query()->where('auditable_type', 'user')->where('event', 'created')->count())->toBe(1);
});

test('setting a password can leave it permanent, for the actor own reset', function () {
    $user = User::factory()->create();

    $this->users->setPassword($user, 'a-new-password', mustChange: false);

    expect($user->fresh()?->must_change_password)->toBeFalse();
});

test('a deleted account still reserves its username and email', function () {
    $user = User::factory()->create(['username' => 'gone', 'email' => 'gone@example.com']);
    $user->delete();

    expect($this->users->isFieldTaken('username', 'GONE', null))->toBeTrue()
        ->and($this->users->isFieldTaken('email', 'gone@example.com', null))->toBeTrue()
        ->and($this->users->isFieldTaken('username', 'gone', $user->id))->toBeFalse();
});

test('only an active, undeleted super admin counts as the last one', function () {
    $superAdmin = superAdmin();

    expect($this->users->isLastSuperAdmin($superAdmin->fresh()))->toBeTrue();

    $second = superAdmin();

    expect($this->users->isLastSuperAdmin($superAdmin->fresh()))->toBeFalse();

    // An inactive holder cannot sign in, so it does not keep the other company.
    $second->update(['status' => RecordStatus::Inactive->value]);

    expect($this->users->isLastSuperAdmin($superAdmin->fresh()))->toBeTrue();
});

test('companies are granted, read back sorted, and the stale selection cleared', function () {
    $user = User::factory()->create();
    $first = Company::factory()->create();
    $second = Company::factory()->create();

    $this->users->syncCompanies($user, [$second->id, $first->id]);
    $user->forceFill(['selected_company_id' => $second->id])->saveQuietly();

    expect($this->users->companyIds($user->fresh()))->toBe([$first->id, $second->id]);

    $this->users->clearSelectedCompany($user);

    expect($user->fresh()?->selected_company_id)->toBeNull();
});

test('a deleted user is listed on the Deleted tab only, and counted there', function () {
    $kept = User::factory()->create(['username' => 'kept']);
    User::factory()->create(['username' => 'gone'])->delete();

    $filters = ['sort' => 'username', 'direction' => 'asc', 'per_page' => 10, 'filter' => []];

    expect($this->users->paginateForList($filters, trashed: false)->pluck('username')->all())
        ->toBe([$kept->username])
        ->and($this->users->paginateForList($filters, trashed: true)->pluck('username')->all())
        ->toBe(['gone'])
        ->and($this->users->tabCounts())->toBe(['active' => 1, 'trashed' => 1]);
});

test('the assignable roles leave super-admin out unless it is asked for', function () {
    Role::findOrCreate(Role::SUPER_ADMIN, 'web');
    Role::findOrCreate('admin', 'web');

    expect($this->users->assignableRoleNames(includeSuperAdmin: false))
        ->not->toContain(Role::SUPER_ADMIN)
        ->and($this->users->assignableRoleNames(includeSuperAdmin: true))
        ->toContain(Role::SUPER_ADMIN);
});
