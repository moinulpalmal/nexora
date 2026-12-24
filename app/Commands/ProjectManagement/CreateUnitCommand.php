<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\UnitData;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Create a unit. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateUnitCommand
{
    public function __construct(private readonly UnitRepository $units) {}

    public function handle(UnitData $data): CommandResult
    {
        return CommandResult::ok($this->units->create($data));
    }
}
