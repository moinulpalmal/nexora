<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a designation for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while anything still uses it ({@see DesignationDeletionGuard}).
 */
class ForceDeleteDesignationCommand
{
    public function __construct(
        private readonly DesignationRepository $designations,
        private readonly DesignationDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Designation $designation): CommandResult
    {
        $blocker = $this->guard->blocker($designation);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($designation, AuditEvent::ForceDeleted, [
            'code' => $designation->code,
            'name' => $designation->name,
        ]);

        $this->designations->forceDelete($designation);

        return CommandResult::ok();
    }
}
