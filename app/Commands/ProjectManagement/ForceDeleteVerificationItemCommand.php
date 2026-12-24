<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a item for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteVerificationItemCommand
{
    public function __construct(
        private readonly VerificationItemRepository $verificationItems,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(VerificationItem $item): CommandResult
    {
        $this->audits->record($item, AuditEvent::ForceDeleted, [
            'name' => $item->name,
            'description' => $item->description,
            'company_id' => $item->company_id,
        ]);

        $this->verificationItems->forceDelete($item);

        return CommandResult::ok();
    }
}
