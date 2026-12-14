<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Bring a soft-deleted category back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreCertificationCategoryCommand
{
    public function __construct(private readonly CertificationCategoryRepository $certificationCategories) {}

    public function handle(CertificationCategory $category): CommandResult
    {
        $this->certificationCategories->restore($category);

        return CommandResult::ok($category);
    }
}
