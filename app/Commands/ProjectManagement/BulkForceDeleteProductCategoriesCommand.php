<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteProductCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteProductCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProductCategoryRepository $productCategories,
        private readonly ForceDeleteProductCategoryCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->productCategories->trashedByIds($ids),
            fn (ProductCategory $category): CommandResult => $this->forceDelete->handle($category),
            fn (ProductCategory $category): string => $category->code,
        );
    }
}
