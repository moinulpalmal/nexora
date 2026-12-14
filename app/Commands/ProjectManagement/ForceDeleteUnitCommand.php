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
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteUnitCommand
{
    public function __construct(
        private readonly UnitRepository $units,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Unit $unit): CommandResult
    {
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
