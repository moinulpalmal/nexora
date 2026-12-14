<?php

namespace App\Commands\Hrm;

use App\Commands\Admin\UserGuards;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;

/**
 * The one rule every employee write shares: a save must not close a sign-in
 * account Admin would not let go of — the actor's own, or the last active
 * super admin's (ARCHITECTURE.md §9.1).
 *
 * It defers to {@see UserGuards::statusBlocker()} rather than restating those
 * rules, so the two screens can never disagree about them.
 *
 * This is **not** a `{Resource}DeletionGuard`: nothing references an employee
 * yet (§9.14), so there is no "still in use" sentence. Projects members and
 * timesheets will bring the first one.
 */
class EmployeeAccountGuard
{
    public function __construct(private readonly UserGuards $users) {}

    /**
     * @param  bool  $keepsAccountOpen  whether the account stays able to sign in after the write
     */
    public function blocker(Employee $employee, bool $keepsAccountOpen): ?string
    {
        $user = $employee->user;

        if ($keepsAccountOpen || $user === null || ! $user->isActive() || $user->trashed()) {
            return null;
        }

        return $this->users->statusBlocker($user, RecordStatus::Inactive);
    }
}
