<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierData;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * Create a supplier in the given company — the actor's selected company, never a
 * value the browser sent (ARCHITECTURE.md §9.10).
 */
class CreateSupplierCommand
{
    public function __construct(private readonly SupplierRepository $suppliers) {}

    public function handle(int $companyId, SupplierData $data): CommandResult
    {
        return CommandResult::ok($this->suppliers->create($companyId, $data));
    }
}
