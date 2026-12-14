<?php

namespace App\Repositories\Admin;

use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\Admin\Role;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The users table over Eloquent and spatie's role relations.
 */
class EloquentUserRepository implements UserRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return User::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->with(['roles:id,name', 'companies:id'])
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => User::query()->count(),
            'trashed' => User::onlyTrashed()->count(),
        ];
    }

    public function create(UserData $data, string $password): User
    {
        $user = new User($data->attributes());
        $user->password = $password;
        $user->must_change_password = true;
        $user->save();

        return $user;
    }

    public function update(User $user, UserData $data): void
    {
        $user->update($data->attributes());
    }

    public function updateDetails(User $user, array $attributes): void
    {
        $user->update($attributes);
    }

    public function setStatus(User $user, RecordStatus $status): void
    {
        $user->update(['status' => $status->value]);
    }

    public function setPassword(User $user, string $password, bool $mustChange): void
    {
        $user->forceFill(['password' => $password, 'must_change_password' => $mustChange])->save();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function restore(User $user): void
    {
        $user->restore();
    }

    public function forceDelete(User $user): void
    {
        $user->forceDelete();
    }

    public function syncRoles(User $user, array $roles): void
    {
        $user->syncRoles($roles);
    }

    public function roleNames(User $user): array
    {
        $names = array_values(array_filter($user->roles()->pluck('name')->all(), is_string(...)));
        sort($names);

        return $names;
    }

    public function syncCompanies(User $user, array $companyIds): void
    {
        $user->companies()->sync($companyIds);
    }

    public function companyIds(User $user): array
    {
        $ids = array_map(intval(...), $user->companies()->pluck('companies.id')->all());
        sort($ids);

        return $ids;
    }

    public function clearSelectedCompany(User $user): void
    {
        $user->forceFill(['selected_company_id' => null])->saveQuietly();
    }

    public function isLastSuperAdmin(User $user): bool
    {
        if (! $user->hasRole(Role::SUPER_ADMIN) || ! $user->isActive() || $user->trashed()) {
            return false;
        }

        return User::query()
            ->role(Role::SUPER_ADMIN)
            ->active()
            ->whereKeyNot($user->getKey())
            ->doesntExist();
    }

    public function isFieldTaken(string $field, string $value, ?int $ignoreId): bool
    {
        return User::withTrashed()
            ->where($field, mb_strtolower(trim($value)))
            ->when($ignoreId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists();
    }

    public function grantableCompanies(): Collection
    {
        return Company::query()->orderBy('name')->get(['id', 'name', 'short_code', 'status']);
    }

    public function assignableRoleNames(bool $includeSuperAdmin): array
    {
        $query = Role::query()->orderBy('name');

        if (! $includeSuperAdmin) {
            $query->whereNot('name', Role::SUPER_ADMIN);
        }

        return array_values(array_filter($query->pluck('name')->all(), is_string(...)));
    }
}
