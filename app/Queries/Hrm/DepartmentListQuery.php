<?php

namespace App\Queries\Hrm;

use App\Http\Resources\Hrm\DepartmentResource;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The departments list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 * Returning the resource collection instead would nest the rows under
 * `data.data` and break every list.
 */
class DepartmentListQuery
{
    public function __construct(
        private readonly DepartmentRepository $departments,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->departments
            ->paginateForList($filters, $trashed)
            ->through(fn (Department $department): array => DepartmentResource::make($department)->toArray($this->request));
    }
}
