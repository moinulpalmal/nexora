<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierData;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Edit a supplier.
 */
class UpdateSupplierCommand
{
    public function __construct(private readonly SupplierRepository $suppliers) {}

    public function handle(Supplier $supplier, SupplierData $data): CommandResult
    {
        $this->suppliers->update($supplier, $data);

        return CommandResult::ok($supplier);
    }
}
