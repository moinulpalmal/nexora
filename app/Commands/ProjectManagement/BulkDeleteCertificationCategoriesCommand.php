<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteCertificationCategoryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteCertificationCategoriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CertificationCategoryRepository $certificationCategories,
        private readonly DeleteCertificationCategoryCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->certificationCategories->activeByIds($ids),
            fn (CertificationCategory $category): CommandResult => $this->delete->handle($category),
            fn (CertificationCategory $category): string => $category->code,
        );
    }
}
