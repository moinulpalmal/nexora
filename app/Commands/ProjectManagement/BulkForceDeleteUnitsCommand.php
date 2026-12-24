<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteUnitCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteUnitsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly UnitRepository $units,
        private readonly ForceDeleteUnitCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->units->trashedByIds($ids),
            fn (Unit $unit): CommandResult => $this->forceDelete->handle($unit),
            fn (Unit $unit): string => $unit->code,
        );
    }
}
