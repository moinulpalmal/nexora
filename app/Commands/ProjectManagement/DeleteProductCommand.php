<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Soft delete a product: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see ProductDeletionGuard}).
 */
class DeleteProductCommand
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductDeletionGuard $guard,
    ) {}

    public function handle(Product $product): CommandResult
    {
        $blocker = $this->guard->blocker($product);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->products->delete($product);

        return CommandResult::ok($product);
    }
}
