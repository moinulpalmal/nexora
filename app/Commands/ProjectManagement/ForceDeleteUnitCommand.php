<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\UnitRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a unit for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while anything still uses it ({@see UnitDeletionGuard}).
 */
class ForceDeleteUnitCommand
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly UnitDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Unit $unit): CommandResult
    {
        $blocker = $this->guard->blocker($unit);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($unit, AuditEvent::ForceDeleted, [
            'code' => $unit->code,
            'name' => $unit->name,
            'symbol' => $unit->symbol,
            'decimal_places' => $unit->decimal_places,
            'description' => $unit->description,
        ]);

        $this->units->forceDelete($unit);

        return CommandResult::ok();
    }
}
