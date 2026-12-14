<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\SupplierCategoryResource;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The suppliercategories list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class SupplierCategoryListQuery
{
    public function __construct(
        private readonly SupplierCategoryRepository $supplierCategories,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->supplierCategories
            ->paginateForList($filters, $trashed)
            ->through(fn (SupplierCategory $category): array => SupplierCategoryResource::make($category)->toArray($this->request));
    }
}
