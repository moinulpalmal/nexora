<?php

namespace App\Repositories\Admin;

use App\Data\Admin\CompanyData;
use App\Models\Admin\Company;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The companies table over Eloquent. Writes go through the model, so `Audited`
 * and `ActorObserver` still fire (§9.3).
 */
class EloquentCompanyRepository implements CompanyRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Company::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->withCount('users')
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Company::query()->count(),
            'trashed' => Company::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Company::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Company::onlyTrashed()->whereKey($ids)->get();
    }

    public function create(CompanyData $data): Company
    {
        return Company::query()->create($data->attributes());
    }

    public function update(Company $company, CompanyData $data): void
    {
        $company->update($data->attributes());
    }

    public function delete(Company $company): void
    {
        $company->delete();
    }

    public function restore(Company $company): void
    {
        $company->restore();
    }

    public function forceDelete(Company $company): void
    {
        $company->forceDelete();
    }
}
