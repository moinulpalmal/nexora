<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\ProductResource;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The products list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class ProductListQuery
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->products
            ->paginateForList($filters, $trashed)
            ->through(fn (Product $product): array => ProductResource::make($product)->toArray($this->request));
    }
}
