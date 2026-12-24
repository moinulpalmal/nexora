<?php

namespace App\Commands\Admin;

use App\Enums\Admin\AuditEvent;
use App\Models\Admin\Company;
use App\Models\User;
use App\Notifications\Admin\AccountChanged;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Give a user access to exactly these companies, record it and tell them
 * (ARCHITECTURE.md §9.10).
 *
 * Recorded by id, like roles by name — the pivot write fires no model event,
 * and who may see which company's records is as access-sensitive as a role. A
 * selection the new set no longer covers is cleared here, not left for
 * `SelectedCompany` to notice.
 *
 * Shared by {@see AssignUserCompaniesCommand}, which adds the "not yourself"
 * guard, and by HRM, which grants an employee's account its own company and is
 * subject to no such rule.
 */
class SyncUserCompanies
{
    use NotifiesAccountChange;

    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<int>  $companyIds  sorted
     */
    public function handle(User $user, array $companyIds): void
    {
        $before = $this->users->companyIds($user);

        $this->users->syncCompanies($user, $companyIds);

        if ($before === $companyIds) {
            return;
        }

        $this->audits->recordChange($user, AuditEvent::CompaniesChanged, ['companies' => $before], ['companies' => $companyIds]);

        if ($user->selected_company_id !== null && ! in_array($user->selected_company_id, $companyIds, true)) {
            $this->users->clearSelectedCompany($user);
        }

        $this->notifyAccountChanged($user, new AccountChanged(
            __('Your companies were changed'),
            $companyIds === []
                ? __('An administrator removed all your companies. You can no longer work in Projects, Accounting or HRM.')
                : __('You may now work in: :companies.', ['companies' => Company::query()->whereKey($companyIds)->orderBy('name')->pluck('name')->implode(', ')]),
        ));
    }
}
