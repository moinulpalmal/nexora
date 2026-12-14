<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProductData;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Edit a product.
 */
class UpdateProductCommand
{
    public function __construct(private readonly ProductRepository $products) {}

    public function handle(Product $product, ProductData $data): CommandResult
    {
        $this->products->update($product, $data);

        return CommandResult::ok($product);
    }
}
