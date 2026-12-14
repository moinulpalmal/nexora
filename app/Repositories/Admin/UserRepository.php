<?php

namespace App\Repositories\Admin;

use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every users table read and write (ARCHITECTURE.md §7).
 *
 * `App\Models\User` sits at the root of `Models/` because the auth stack,
 * Fortify and spatie expect it there (§4); it is administered by Admin, so its
 * repository is Admin's.
 */
interface UserRepository
{
    /**
     * One page of the list, with each user's roles and companies.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * Create the account with a temporary password: it was someone else's
     * choice, so the user must change it at first sign-in (§9.2).
     */
    public function create(UserData $data, string $password): User;

    public function update(User $user, UserData $data): void;

    /**
     * Write only these columns — the account details an HRM employee copies
     * onto their sign-in account, which are a part of a user, not a whole one.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateDetails(User $user, array $attributes): void;

    /**
     * Activate or deactivate the account. Audited like any other change: it
     * decides whether somebody can sign in (§9.3.1).
     */
    public function setStatus(User $user, RecordStatus $status): void;

    /**
     * Set a password, and whether it must be changed at next sign-in.
     */
    public function setPassword(User $user, string $password, bool $mustChange): void;

    public function delete(User $user): void;

    public function restore(User $user): void;

    public function forceDelete(User $user): void;

    /**
     * Replace the user's roles with exactly these.
     *
     * @param  list<string>  $roles
     */
    public function syncRoles(User $user, array $roles): void;

    /**
     * Sorted, so an unchanged set compares equal in `recordChange()`.
     *
     * @return list<string>
     */
    public function roleNames(User $user): array;

    /**
     * Replace the companies the user may work in (§9.10).
     *
     * @param  list<int>  $companyIds
     */
    public function syncCompanies(User $user, array $companyIds): void;

    /**
     * Sorted, so an unchanged set compares equal.
     *
     * @return list<int>
     */
    public function companyIds(User $user): array;

    /**
     * Forget the user's selected company, quietly — it is not an account detail
     * worth an audit row.
     */
    public function clearSelectedCompany(User $user): void;

    /**
     * Whether this user is the only *active* super admin left.
     *
     * Inactive and deleted super admins cannot sign in, so they do not count:
     * losing the last active one would leave nobody able to administer anything.
     */
    public function isLastSuperAdmin(User $user): bool;

    /**
     * Whether a username or email is already taken, deleted rows included — the
     * unique indexes include them.
     */
    public function isFieldTaken(string $field, string $value, ?int $ignoreId): bool;

    /**
     * Every undeleted company, for the Companies dialog — inactive ones
     * included, since a grant outlives a deactivation.
     *
     * @return Collection<int, Company>
     */
    public function grantableCompanies(): Collection;

    /**
     * The role names the actor may hand out — `super-admin` only by a super
     * admin.
     *
     * @return list<string>
     */
    public function assignableRoleNames(bool $includeSuperAdmin): array;
}
