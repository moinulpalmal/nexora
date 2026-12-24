<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a department for good, recording what it was first — Eloquent cannot
 * see a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while employees are in it ({@see DepartmentDeletionGuard}).
 */
class ForceDeleteDepartmentCommand
{
    public function __construct(
        private readonly DepartmentRepository $departments,
        private readonly DepartmentDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Department $department): CommandResult
    {
        $blocker = $this->guard->blocker($department);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($department, AuditEvent::ForceDeleted, [
            'code' => $department->code,
            'name' => $department->name,
            'company_id' => $department->company_id,
        ]);

        $this->departments->forceDelete($department);

        return CommandResult::ok();
    }
}
