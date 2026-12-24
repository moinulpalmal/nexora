<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\CertificationCategoryData;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Create a category. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateCertificationCategoryCommand
{
    public function __construct(private readonly CertificationCategoryRepository $certificationCategories) {}

    public function handle(CertificationCategoryData $data): CommandResult
    {
        return CommandResult::ok($this->certificationCategories->create($data));
    }
}
