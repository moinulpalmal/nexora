<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteSupplierCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteSuppliersCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly ForceDeleteSupplierCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->suppliers->trashedByIds($ids),
            fn (Supplier $supplier): CommandResult => $this->forceDelete->handle($supplier),
            fn (Supplier $supplier): string => $supplier->code,
        );
    }
}
