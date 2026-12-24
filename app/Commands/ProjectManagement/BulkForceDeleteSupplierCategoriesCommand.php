<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteSupplierCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteSupplierCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly SupplierCategoryRepository $supplierCategories,
        private readonly ForceDeleteSupplierCategoryCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->supplierCategories->trashedByIds($ids),
            fn (SupplierCategory $category): CommandResult => $this->forceDelete->handle($category),
            fn (SupplierCategory $category): string => $category->code,
        );
    }
}
