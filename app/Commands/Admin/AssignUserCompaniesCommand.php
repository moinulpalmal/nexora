<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\User;

/**
 * Replace the companies a user may work in, from their Companies dialog
 * (ARCHITECTURE.md §9.10).
 *
 * Refused for your own account ({@see UserGuards::refuseCompanies()}): nobody
 * re-grants their own access, the same rule as roles. The write itself, its
 * audit row and the bell are {@see SyncUserCompanies}, which HRM reuses
 * without this guard when it grants an employee's account its own company.
 */
class AssignUserCompaniesCommand
{
    public function __construct(
        private readonly UserGuards $guards,
        private readonly SyncUserCompanies $companies,
    ) {}

    /**
     * @param  list<int>  $companyIds  sorted
     */
    public function handle(User $user, array $companyIds): CommandResult
    {
        $refusal = $this->guards->refuseCompanies($user) ?? $this->guards->refuseProtected($user);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->companies->handle($user, $companyIds);

        return CommandResult::ok($user);
    }
}
