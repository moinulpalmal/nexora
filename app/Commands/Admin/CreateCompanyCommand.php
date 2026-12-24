<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Data\Admin\CompanyData;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;
use Illuminate\Support\Facades\DB;

/**
 * Create a company with the Projects product-category starter set in it (owner,
 * 2026-11-03), in one transaction: a company never exists without the set.
 *
 * This is the shape of a write that spans resources (ARCHITECTURE.md §7): the
 * outer command owns the transaction and calls the other module's command, which
 * joins it. Each category is an ordinary, audited create.
 */
class CreateCompanyCommand
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly AddProductCategoryStarterSetCommand $starterSet,
    ) {}

    public function handle(CompanyData $data): CommandResult
    {
        $company = DB::transaction(function () use ($data): Company {
            $company = $this->companies->create($data);

            $this->starterSet->handle($company);

            return $company;
        });

        return CommandResult::ok($company);
    }
}
