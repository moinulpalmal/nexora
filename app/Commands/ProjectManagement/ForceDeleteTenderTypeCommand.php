<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a tenderType for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteTenderTypeCommand
{
    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(TenderType $tenderType): CommandResult
    {
        $this->audits->record($tenderType, AuditEvent::ForceDeleted, [
            'code' => $tenderType->code,
            'name' => $tenderType->name,
        ]);

        $this->tenderTypes->forceDelete($tenderType);

        return CommandResult::ok();
    }
}
