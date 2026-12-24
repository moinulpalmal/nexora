<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Soft delete a category: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see ProductCategoryDeletionGuard}).
 */
class DeleteProductCategoryCommand
{
    public function __construct(
        private readonly ProductCategoryRepository $productCategories,
        private readonly ProductCategoryDeletionGuard $guard,
    ) {}

    public function handle(ProductCategory $category): CommandResult
    {
        $blocker = $this->guard->blocker($category);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->productCategories->delete($category);

        return CommandResult::ok($category);
    }
}
