<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;

/**
 * Delete a role. Roles are not restorable: there is nothing to soft delete.
 *
 * Refused while anyone holds it, and always for the super-admin role
 * ({@see RoleDeletionGuard::refuseDelete()}), which also picks the severity.
 */
class DeleteRoleCommand
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly RoleDeletionGuard $guard,
    ) {}

    public function handle(Role $role): CommandResult
    {
        $refusal = $this->guard->refuseDelete($role);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->roles->delete($role);

        return CommandResult::ok();
    }
}
