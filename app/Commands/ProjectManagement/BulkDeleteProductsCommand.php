<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteProductCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteProductsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProductRepository $products,
        private readonly DeleteProductCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->products->activeByIds($ids),
            fn (Product $product): CommandResult => $this->delete->handle($product),
            fn (Product $product): string => $product->code,
        );
    }
}
