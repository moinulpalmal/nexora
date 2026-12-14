<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteSupplierCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteSupplierCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly SupplierCategoryRepository $supplierCategories,
        private readonly DeleteSupplierCategoryCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->supplierCategories->activeByIds($ids),
            fn (SupplierCategory $category): CommandResult => $this->delete->handle($category),
            fn (SupplierCategory $category): string => $category->code,
        );
    }
}
