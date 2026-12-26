<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a certification for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while any supplier still holds it ({@see CertificationDeletionGuard}).
 */
class ForceDeleteCertificationCommand
{
    public function __construct(
        private readonly CertificationRepository $certifications,
        private readonly CertificationDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Certification $certification): CommandResult
    {
        $blocker = $this->guard->blocker($certification);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($certification, AuditEvent::ForceDeleted, [
            'code' => $certification->code,
            'name' => $certification->name,
            'issuing_body' => $certification->issuing_body,
            'version' => $certification->version,
            'description' => $certification->description,
        ]);

        $this->certifications->forceDelete($certification);

        return CommandResult::ok();
    }
}
