<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteProductCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteProductCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProductCategoryRepository $productCategories,
        private readonly DeleteProductCategoryCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->productCategories->activeByIds($ids),
            fn (ProductCategory $category): CommandResult => $this->delete->handle($category),
            fn (ProductCategory $category): string => $category->code,
        );
    }
}
