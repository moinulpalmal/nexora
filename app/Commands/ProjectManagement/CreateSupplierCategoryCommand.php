<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierCategoryData;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * Create a category. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateSupplierCategoryCommand
{
    public function __construct(private readonly SupplierCategoryRepository $supplierCategories) {}

    public function handle(SupplierCategoryData $data): CommandResult
    {
        return CommandResult::ok($this->supplierCategories->create($data));
    }
}
