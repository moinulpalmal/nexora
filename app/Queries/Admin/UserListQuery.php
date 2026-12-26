<?php

namespace App\Queries\Admin;

use App\Commands\Admin\UserGuards;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of Admin → Users (ARCHITECTURE.md §7).
 *
 * Each row carries two facts the table needs but the row does not know:
 * whether it is the signed-in user, and whether it is the last active super
 * admin — the two rules that disable its actions in the UI. They come from the
 * same guard and repository the commands are bound by, so a row the screen
 * shows as untouchable is one the server would refuse.
 *
 * The paginator is returned **mapped through** the resource, not as a resource
 * collection, so the flat `current_page` / `last_page` shape the shared
 * pagination component expects survives (§7).
 */
class UserListQuery
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, non-empty-array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->users->paginateForList($filters, $trashed)
            ->through(fn (User $user): array => [
                ...UserResource::make($user)->toArray($this->request),
                'is_self' => $this->guards->isActor($user),
                'is_last_super_admin' => $this->users->isLastSuperAdmin($user),
                // A super admin's row, seen by someone who is not one: the
                // commands refuse every change, so the screen offers none.
                'is_protected' => $this->guards->refuseProtected($user) !== null,
            ]);
    }
}
