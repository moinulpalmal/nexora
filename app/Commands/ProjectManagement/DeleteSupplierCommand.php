<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Soft delete a supplier: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteSupplierCommand
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
    ) {}

    public function handle(Supplier $supplier): CommandResult
    {
        $this->suppliers->delete($supplier);

        return CommandResult::ok($supplier);
    }
}
