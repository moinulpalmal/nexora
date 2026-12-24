<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a category for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while anything still uses it ({@see CertificationCategoryDeletionGuard}).
 */
class ForceDeleteCertificationCategoryCommand
{
    public function __construct(
        private readonly CertificationCategoryRepository $certificationCategories,
        private readonly CertificationCategoryDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(CertificationCategory $category): CommandResult
    {
        $blocker = $this->guard->blocker($category);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($category, AuditEvent::ForceDeleted, [
            'code' => $category->code,
            'name' => $category->name,
            'description' => $category->description,
        ]);

        $this->certificationCategories->forceDelete($category);

        return CommandResult::ok();
    }
}
