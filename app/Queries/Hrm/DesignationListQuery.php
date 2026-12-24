<?php

namespace App\Queries\Hrm;

use App\Http\Resources\Hrm\DesignationResource;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The designations list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class DesignationListQuery
{
    public function __construct(
        private readonly DesignationRepository $designations,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->designations
            ->paginateForList($filters, $trashed)
            ->through(fn (Designation $designation): array => DesignationResource::make($designation)->toArray($this->request));
    }
}
