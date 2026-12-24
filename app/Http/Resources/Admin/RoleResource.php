<?php

namespace App\Http\Resources\Admin;

use App\Models\Admin\Role;
use App\Queries\Admin\RoleListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the roles list (ARCHITECTURE.md §7). `deletion_blocker` is the
 * guard's answer, not a column, so {@see RoleListQuery}
 * adds it.
 *
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'permissions' => $this->permissions->pluck('name')->sort()->values(),
            'permissions_count' => $this->permissions_count,
            'users_count' => $this->users_count,
            'is_super_admin' => $this->isSuperAdmin(),
        ];
    }
}
