<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\CompanyData;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;

/**
 * Edit a company. Deactivating needs no guard — `SelectedCompany` moves anyone
 * working in it on (ARCHITECTURE.md §9.10).
 */
class UpdateCompanyCommand
{
    public function __construct(private readonly CompanyRepository $companies) {}

    public function handle(Company $company, CompanyData $data): CommandResult
    {
        $this->companies->update($company, $data);

        return CommandResult::ok($company);
    }
}
