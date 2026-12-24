<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteCertificationCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteCertificationCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CertificationCategoryRepository $certificationCategories,
        private readonly ForceDeleteCertificationCategoryCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->certificationCategories->trashedByIds($ids),
            fn (CertificationCategory $category): CommandResult => $this->forceDelete->handle($category),
            fn (CertificationCategory $category): string => $category->code,
        );
    }
}
