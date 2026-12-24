<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Bring a soft-deleted supplier back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreSupplierCommand
{
    public function __construct(private readonly SupplierRepository $suppliers) {}

    public function handle(Supplier $supplier): CommandResult
    {
        $this->suppliers->restore($supplier);

        return CommandResult::ok($supplier);
    }
}
