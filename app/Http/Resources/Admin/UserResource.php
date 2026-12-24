<?php

namespace App\Http\Resources\Admin;

use App\Models\User;
use App\Queries\Admin\UserListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the users table (ARCHITECTURE.md §7).
 *
 * The self- and last-super-admin flags are not here: they are facts about the
 * actor and the table, not about the row, so {@see UserListQuery}
 * adds them.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'employee_code' => $this->employee_code,
            'status' => $this->status->value,
            'avatar_url' => $this->avatar_url,
            'roles' => $this->roles->pluck('name')->sort()->values(),
            'companies' => $this->companies->pluck('id')->sort()->values(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
