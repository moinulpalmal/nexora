<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\RoleData;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;
use Illuminate\Support\Facades\DB;

/**
 * Rename a role and reset its permissions, in one transaction.
 *
 * Refused for the super-admin role ({@see RoleDeletionGuard::refuseUpdate()}).
 */
class UpdateRoleCommand
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly RoleDeletionGuard $guard,
        private readonly SyncRolePermissions $permissions,
    ) {}

    public function handle(Role $role, RoleData $data): CommandResult
    {
        $refusal = $this->guard->refuseUpdate($role);

        if ($refusal !== null) {
            return $refusal;
        }

        DB::transaction(function () use ($role, $data): void {
            $this->roles->rename($role, $data->name);

            $this->permissions->handle($role, $data->permissions);
        });

        return CommandResult::ok($role);
    }
}
