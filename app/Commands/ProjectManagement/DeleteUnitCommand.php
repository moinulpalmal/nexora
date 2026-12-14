<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Soft delete a unit: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteUnitCommand
{
    public function __construct(
        private readonly UnitRepository $units,
    ) {}

    public function handle(Unit $unit): CommandResult
    {
        $this->units->delete($unit);

        return CommandResult::ok($unit);
    }
}
