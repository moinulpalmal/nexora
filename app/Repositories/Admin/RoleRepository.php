<?php

namespace App\Repositories\Admin;

use App\Commands\Admin\RoleDeletionGuard;
use App\Models\Admin\Role;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Every roles table read and write (ARCHITECTURE.md §7).
 *
 * Roles are spatie's, so the permission pivot is written through the model's
 * own `syncPermissions()`; a pivot write fires no model event, which is why the
 * command records it through `AuditRecorder` (§9.3).
 */
interface RoleRepository
{
    /**
     * One page of the list, with each role's permissions and its two counts.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Role>
     */
    public function paginateForList(array $filters): LengthAwarePaginator;

    public function create(string $name): Role;

    public function rename(Role $role, string $name): void;

    public function delete(Role $role): void;

    /**
     * Replace the role's permissions with exactly these.
     *
     * @param  list<string>  $permissions
     */
    public function syncPermissions(Role $role, array $permissions): void;

    /**
     * The role's permission names, sorted — so an unchanged set compares equal
     * in `AuditRecorder::recordChange()`.
     *
     * @return list<string>
     */
    public function permissionNames(Role $role): array;

    /**
     * Whether anyone still holds the role, for {@see RoleDeletionGuard}.
     */
    public function isHeldByAnyone(Role $role): bool;
}
