<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;

/**
 * What may refuse a role write (ARCHITECTURE.md §9.1, §9.14).
 *
 * Unlike a master table's guard, this one returns the **whole refusal**, not
 * just a sentence: the severity depends on which rule fired (§8.8). A role
 * someone still holds is a `warning` — the actor can clear it by unassigning it
 * — while the super-admin role is an `error` no work lifts.
 *
 * The super-admin role is fixed because it passes every check through
 * `Gate::before`: renaming it would silently break that bypass, and its
 * permission list is informational.
 */
class RoleDeletionGuard
{
    public function __construct(private readonly RoleRepository $roles) {}

    /**
     * Why this role may not be edited, or `null` when it may.
     */
    public function refuseUpdate(Role $role): ?CommandResult
    {
        if ($role->isSuperAdmin()) {
            return CommandResult::refused(
                __('The super-admin role cannot be changed. It already passes every check.'),
                CommandResult::ERROR,
            );
        }

        return null;
    }

    /**
     * Why this role may not be deleted, or `null` when it may.
     */
    public function refuseDelete(Role $role): ?CommandResult
    {
        if ($role->isSuperAdmin()) {
            return CommandResult::refused(__('The super-admin role cannot be deleted.'), CommandResult::ERROR);
        }

        if ($this->roles->isHeldByAnyone($role)) {
            return CommandResult::refused(__('This role is still assigned to users. Remove it from them first.'));
        }

        return null;
    }

    /**
     * The refusal sentence alone, for the list's `deletion_blocker` column.
     */
    public function blocker(Role $role): ?string
    {
        return $this->refuseDelete($role)?->message;
    }
}
