<?php

namespace App\Commands\Hrm;

use App\Commands\Admin\UserGuards;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\User;

/**
 * The rules every employee write shares: a save must not close a sign-in
 * account Admin would not let go of — the actor's own, or the last active
 * super admin's — and **must not touch a super admin's account at all** unless
 * a super admin makes it (ARCHITECTURE.md §9.1). The second matters because
 * the account copies the employee's email: changing it, then using "forgot
 * password", would be a way in.
 *
 * It defers to {@see UserGuards} rather than restating those rules, so the two
 * screens can never disagree about them.
 *
 * This is **not** a `{Resource}DeletionGuard`: the "still in use" sentence
 * (a project's manager) is {@see EmployeeDeletionGuard}'s.
 */
class EmployeeAccountGuard
{
    public function __construct(private readonly UserGuards $users) {}

    /**
     * @param  bool  $keepsAccountOpen  whether the account stays able to sign in after the write
     * @param  array<string, mixed>  $attributes  what the write sets on the employee; none for a delete
     */
    public function blocker(Employee $employee, bool $keepsAccountOpen, array $attributes = []): ?string
    {
        $user = $employee->user;

        if ($user === null) {
            return null;
        }

        if ($this->changesAccount($employee, $user, $keepsAccountOpen, $attributes)) {
            $protected = $this->users->protectedBlocker($user);

            if ($protected !== null) {
                return $protected;
            }
        }

        if ($keepsAccountOpen || ! $user->isActive() || $user->trashed()) {
            return null;
        }

        return $this->users->statusBlocker($user, RecordStatus::Inactive);
    }

    /**
     * Whether the write would open or close the account, or copy a different
     * name, email, phone or employee ID onto it.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function changesAccount(Employee $employee, User $user, bool $keepsAccountOpen, array $attributes): bool
    {
        if ($keepsAccountOpen !== ($user->isActive() && ! $user->trashed())) {
            return true;
        }

        if ($attributes === []) {
            return false;
        }

        $after = (clone $employee)->forceFill($attributes);

        foreach (EmployeeAccount::accountAttributes($after) as $key => $value) {
            // `User` lowercases these two as it stores them.
            $same = in_array($key, ['email', 'username'], true)
                ? mb_strtolower((string) $value) === mb_strtolower((string) $user->getAttribute($key))
                : (string) $value === (string) $user->getAttribute($key);

            if (! $same) {
                return true;
            }
        }

        return false;
    }
}
