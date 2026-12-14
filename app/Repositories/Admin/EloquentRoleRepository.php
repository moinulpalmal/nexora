<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Role;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The roles table over Eloquent and spatie's own relations.
 */
class EloquentRoleRepository implements RoleRepository
{
    public function paginateForList(array $filters): LengthAwarePaginator
    {
        return Role::query()
            ->with('permissions:id,name')
            ->withCount(['permissions', 'users'])
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function create(string $name): Role
    {
        return Role::query()->create(['name' => $name, 'guard_name' => 'web']);
    }

    public function rename(Role $role, string $name): void
    {
        $role->update(['name' => $name]);
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    public function syncPermissions(Role $role, array $permissions): void
    {
        $role->syncPermissions($permissions);
    }

    public function permissionNames(Role $role): array
    {
        $names = array_values(array_filter($role->permissions()->pluck('name')->all(), is_string(...)));
        sort($names);

        return $names;
    }

    public function isHeldByAnyone(Role $role): bool
    {
        return $role->users()->exists();
    }
}
