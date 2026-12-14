<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Bring a soft-deleted category back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreProductCategoryCommand
{
    public function __construct(private readonly ProductCategoryRepository $productCategories) {}

    public function handle(ProductCategory $category): CommandResult
    {
        $this->productCategories->restore($category);

        return CommandResult::ok($category);
    }
}
