<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteProductCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteProductsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProductRepository $products,
        private readonly ForceDeleteProductCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->products->trashedByIds($ids),
            fn (Product $product): CommandResult => $this->forceDelete->handle($product),
            fn (Product $product): string => $product->code,
        );
    }
}
