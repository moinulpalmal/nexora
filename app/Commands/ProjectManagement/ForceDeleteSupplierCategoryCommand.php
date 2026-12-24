<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a category for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while anything still uses it ({@see SupplierCategoryDeletionGuard}).
 */
class ForceDeleteSupplierCategoryCommand
{
    public function __construct(
        private readonly SupplierCategoryRepository $supplierCategories,
        private readonly SupplierCategoryDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(SupplierCategory $category): CommandResult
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

        $this->supplierCategories->forceDelete($category);

        return CommandResult::ok();
    }
}
