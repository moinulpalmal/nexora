<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProductCategoryData;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Edit a category.
 */
class UpdateProductCategoryCommand
{
    public function __construct(private readonly ProductCategoryRepository $productCategories) {}

    public function handle(ProductCategory $category, ProductCategoryData $data): CommandResult
    {
        $this->productCategories->update($category, $data);

        return CommandResult::ok($category);
    }
}
