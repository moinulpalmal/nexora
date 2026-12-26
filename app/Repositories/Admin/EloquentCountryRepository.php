<?php

namespace App\Repositories\Admin;

use App\Data\Admin\CountryData;
use App\Enums\RecordStatus;
use App\Models\Admin\Country;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The countries table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentCountryRepository implements CountryRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Country::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Country::query()->count(),
            'trashed' => Country::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Country::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Country::onlyTrashed()->whereKey($ids)->get();
    }

    public function activeCurrencyCodes(): array
    {
        $codes = Country::query()
            ->where('status', RecordStatus::Active->value)
            ->whereNotNull('currency_code')
            ->where('currency_code', '!=', '')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->map(fn (mixed $code): string => (string) $code)
            ->all();

        return array_values($codes);
    }

    public function create(CountryData $data): Country
    {
        return Country::create($data->attributes());
    }

    public function update(Country $country, CountryData $data): void
    {
        $country->update($data->attributes());
    }

    public function delete(Country $country): void
    {
        $country->delete();
    }

    public function restore(Country $country): void
    {
        $country->restore();
    }

    public function forceDelete(Country $country): void
    {
        $country->forceDelete();
    }

    public function allForOptions(): Collection
    {
        return Country::query()->orderBy('name')->get(['id', 'iso2', 'name', 'status']);
    }
}
