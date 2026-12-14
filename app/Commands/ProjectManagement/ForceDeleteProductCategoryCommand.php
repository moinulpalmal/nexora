<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a category for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while anything still uses it ({@see ProductCategoryDeletionGuard}).
 */
class ForceDeleteProductCategoryCommand
{
    public function __construct(
        private readonly ProductCategoryRepository $productCategories,
        private readonly ProductCategoryDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProductCategory $category): CommandResult
    {
        $blocker = $this->guard->blocker($category);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($category, AuditEvent::ForceDeleted, [
            'code' => $category->code,
            'name' => $category->name,
            'description' => $category->description,
            'company_id' => $category->company_id,
        ]);

        $this->productCategories->forceDelete($category);

        return CommandResult::ok();
    }
}
