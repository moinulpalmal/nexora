<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteSupplierCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteSuppliersCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly DeleteSupplierCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->suppliers->activeByIds($ids),
            fn (Supplier $supplier): CommandResult => $this->delete->handle($supplier),
            fn (Supplier $supplier): string => $supplier->code,
        );
    }
}
