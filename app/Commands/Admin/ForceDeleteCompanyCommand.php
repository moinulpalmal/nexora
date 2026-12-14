<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a company for good, recording what it was first — afterwards the trail
 * has only its id (ARCHITECTURE.md §9.3).
 *
 * Refused while any record still belongs to it ({@see CompanyDeletionGuard}).
 */
class ForceDeleteCompanyCommand
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly CompanyDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Company $company): CommandResult
    {
        $blocker = $this->guard->blocker($company);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($company, AuditEvent::ForceDeleted, [
            'name' => $company->name,
            'short_code' => $company->short_code,
        ]);

        $this->companies->forceDelete($company);

        return CommandResult::ok();
    }
}
