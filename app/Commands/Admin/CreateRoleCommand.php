<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\RoleData;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;
use Illuminate\Support\Facades\DB;

/**
 * Create a role with the permissions ticked in the picker, in one transaction —
 * a role never exists for a moment with the wrong permissions.
 */
class CreateRoleCommand
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly SyncRolePermissions $permissions,
    ) {}

    public function handle(RoleData $data): CommandResult
    {
        $role = DB::transaction(function () use ($data): Role {
            $role = $this->roles->create($data->name);

            $this->permissions->handle($role, $data->permissions);

            return $role;
        });

        return CommandResult::ok($role);
    }
}
