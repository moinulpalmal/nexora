<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Bring a soft-deleted category back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreSupplierCategoryCommand
{
    public function __construct(private readonly SupplierCategoryRepository $supplierCategories) {}

    public function handle(SupplierCategory $category): CommandResult
    {
        $this->supplierCategories->restore($category);

        return CommandResult::ok($category);
    }
}
