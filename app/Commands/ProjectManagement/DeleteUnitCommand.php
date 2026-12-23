<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Soft delete a unit: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see UnitDeletionGuard}).
 */
class DeleteUnitCommand
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly UnitDeletionGuard $guard,
    ) {}

    public function handle(Unit $unit): CommandResult
    {
        $blocker = $this->guard->blocker($unit);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->units->delete($unit);

        return CommandResult::ok($unit);
    }
}
