<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Soft delete a category: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see CertificationCategoryDeletionGuard}).
 */
class DeleteCertificationCategoryCommand
{
    public function __construct(
        private readonly CertificationCategoryRepository $certificationCategories,
        private readonly CertificationCategoryDeletionGuard $guard,
    ) {}

    public function handle(CertificationCategory $category): CommandResult
    {
        $blocker = $this->guard->blocker($category);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->certificationCategories->delete($category);

        return CommandResult::ok($category);
    }
}
