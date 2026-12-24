<?php

namespace App\Queries\Admin;

use App\Models\Admin\Company;
use App\Repositories\Admin\UserRepository;

/**
 * The companies a user may be granted, for the Companies dialog (§9.10).
 *
 * Every undeleted company, inactive ones included and marked: a grant outlives
 * a deactivation, and becomes usable again when the company is reactivated.
 */
class GrantableCompaniesQuery
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @return list<array{id: int, name: string, short_code: string, is_active: bool}>
     */
    public function handle(): array
    {
        return array_values($this->users->grantableCompanies()
            ->map(fn (Company $company): array => [
                'id' => $company->id,
                'name' => $company->name,
                'short_code' => $company->short_code,
                'is_active' => $company->isActive(),
            ])
            ->all());
    }
}
