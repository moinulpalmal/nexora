<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Soft delete a category: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see SupplierCategoryDeletionGuard}).
 */
class DeleteSupplierCategoryCommand
{
    public function __construct(
        private readonly SupplierCategoryRepository $supplierCategories,
        private readonly SupplierCategoryDeletionGuard $guard,
    ) {}

    public function handle(SupplierCategory $category): CommandResult
    {
        $blocker = $this->guard->blocker($category);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->supplierCategories->delete($category);

        return CommandResult::ok($category);
    }
}
