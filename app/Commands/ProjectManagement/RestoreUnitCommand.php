<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;

/**
 * Bring a soft-deleted unit back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreUnitCommand
{
    public function __construct(private readonly UnitRepository $units) {}

    public function handle(Unit $unit): CommandResult
    {
        $this->units->restore($unit);

        return CommandResult::ok($unit);
    }
}
