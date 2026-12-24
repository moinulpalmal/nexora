<?php

namespace App\Commands\Admin;

use App\Enums\Admin\AuditEvent;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Give a role exactly these permissions, and record the change by name.
 *
 * A pivot write fires no model event, so Eloquent cannot see it: the audit row
 * comes from {@see AuditRecorder} (ARCHITECTURE.md §9.3), which writes nothing
 * when the set did not actually change. Shared by
 * {@see CreateRoleCommand} and {@see UpdateRoleCommand}, which is why it is a
 * class of its own rather than a private method of either.
 */
class SyncRolePermissions
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(Role $role, array $permissions): void
    {
        $before = $this->roles->permissionNames($role);

        $this->roles->syncPermissions($role, $permissions);

        $this->audits->recordChange(
            $role,
            AuditEvent::PermissionsChanged,
            ['permissions' => $before],
            ['permissions' => $this->roles->permissionNames($role)],
        );
    }
}
