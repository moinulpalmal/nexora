<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Soft delete a product: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteProductCommand
{
    public function __construct(
        private readonly ProductRepository $products,
    ) {}

    public function handle(Product $product): CommandResult
    {
        $this->products->delete($product);

        return CommandResult::ok($product);
    }
}
