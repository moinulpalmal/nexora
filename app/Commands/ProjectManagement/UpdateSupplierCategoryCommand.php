<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierCategoryData;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Edit a category.
 */
class UpdateSupplierCategoryCommand
{
    public function __construct(private readonly SupplierCategoryRepository $supplierCategories) {}

    public function handle(SupplierCategory $category, SupplierCategoryData $data): CommandResult
    {
        $this->supplierCategories->update($category, $data);

        return CommandResult::ok($category);
    }
}
