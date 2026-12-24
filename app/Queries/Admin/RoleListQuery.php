<?php

namespace App\Queries\Admin;

use App\Commands\Admin\RoleDeletionGuard;
use App\Http\Resources\Admin\RoleResource;
use App\Models\Admin\Role;
use App\Repositories\Admin\RoleRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The roles list (ARCHITECTURE.md §7). There are no Active/Deleted tabs: a role
 * is not restorable.
 *
 * Each row carries its `deletion_blocker` so the page can say why a role cannot
 * go before anyone clicks — the guard's sentence, the same one the command
 * would refuse with.
 */
class RoleListQuery
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly RoleDeletionGuard $guard,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, non-empty-array<string, mixed>>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        return $this->roles
            ->paginateForList($filters)
            ->through(fn (Role $role): array => [
                ...RoleResource::make($role)->toArray($this->request),
                'deletion_blocker' => $this->guard->blocker($role),
            ]);
    }
}
