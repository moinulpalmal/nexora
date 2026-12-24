<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;

/**
 * Soft delete a company: it moves to Deleted, keeps its name and short code
 * reserved, and can be restored.
 *
 * Refused while any record still belongs to it ({@see CompanyDeletionGuard}).
 */
class DeleteCompanyCommand
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly CompanyDeletionGuard $guard,
    ) {}

    public function handle(Company $company): CommandResult
    {
        $blocker = $this->guard->blocker($company);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->companies->delete($company);

        return CommandResult::ok($company);
    }
}
