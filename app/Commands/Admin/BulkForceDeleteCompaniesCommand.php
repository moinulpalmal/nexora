<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;

/**
 * Permanently delete the ticked companies (Deleted tab), each through {@see ForceDeleteCompanyCommand} so every
 * row is put to the deletion guard and audited on its own (ARCHITECTURE.md
 * §8.6). A company a guard keeps is named by its short code in the toast.
 */
class BulkForceDeleteCompaniesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly ForceDeleteCompanyCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->companies->trashedByIds($ids),
            fn (Company $company): CommandResult => $this->forceDelete->handle($company),
            fn (Company $company): string => $company->short_code,
        );
    }
}
