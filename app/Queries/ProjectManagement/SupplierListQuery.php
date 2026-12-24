<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\SupplierResource;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The suppliers list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class SupplierListQuery
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->suppliers
            ->paginateForList($filters, $trashed)
            ->through(fn (Supplier $supplier): array => SupplierResource::make($supplier)->toArray($this->request));
    }
}
