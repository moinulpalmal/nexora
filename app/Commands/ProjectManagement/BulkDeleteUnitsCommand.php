<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteUnitCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteUnitsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly UnitRepository $units,
        private readonly DeleteUnitCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->units->activeByIds($ids),
            fn (Unit $unit): CommandResult => $this->delete->handle($unit),
            fn (Unit $unit): string => $unit->code,
        );
    }
}
