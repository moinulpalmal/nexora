<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Bring a soft-deleted product back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreProductCommand
{
    public function __construct(private readonly ProductRepository $products) {}

    public function handle(Product $product): CommandResult
    {
        $this->products->restore($product);

        return CommandResult::ok($product);
    }
}
