<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;

/**
 * Bring a soft-deleted company back to Active. Its name and short code stayed
 * reserved while it was away, so there is nothing to clash with.
 */
class RestoreCompanyCommand
{
    public function __construct(private readonly CompanyRepository $companies) {}

    public function handle(Company $company): CommandResult
    {
        $this->companies->restore($company);

        return CommandResult::ok($company);
    }
}
