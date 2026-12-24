<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\TenderTypeResource;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The tendertypes list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class TenderTypeListQuery
{
    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->tenderTypes
            ->paginateForList($filters, $trashed)
            ->through(fn (TenderType $tenderType): array => TenderTypeResource::make($tenderType)->toArray($this->request));
    }
}
