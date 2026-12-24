<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\CertificationCategoryData;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Edit a category.
 */
class UpdateCertificationCategoryCommand
{
    public function __construct(private readonly CertificationCategoryRepository $certificationCategories) {}

    public function handle(CertificationCategory $category, CertificationCategoryData $data): CommandResult
    {
        $this->certificationCategories->update($category, $data);

        return CommandResult::ok($category);
    }
}
