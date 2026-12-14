<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\UnitData;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Edit a unit.
 */
class UpdateUnitCommand
{
    public function __construct(private readonly UnitRepository $units) {}

    public function handle(Unit $unit, UnitData $data): CommandResult
    {
        $this->units->update($unit, $data);

        return CommandResult::ok($unit);
    }
}
