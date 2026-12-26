<?php

namespace App\Repositories\Admin;

use App\Data\Admin\CountryData;
use App\Models\Admin\Country;
use App\Queries\Admin\CountryOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every countries table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface CountryRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Country>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * The two tab counts.
     *
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * The live rows among the given ids, for a bulk write.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Country>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Country>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * The distinct ISO 4217 currency codes of the active, undeleted countries,
     * in alphabetical order — what a project's currency is picked from
     * (owner, 2026-12-22; there is no currency master).
     *
     * @return list<string>
     */
    public function activeCurrencyCodes(): array;

    /**
     * Write a new country. Group-wide: no company is stamped (§9.10).
     */
    public function create(CountryData $data): Country;

    public function update(Country $country, CountryData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Country $country): void;

    public function restore(Country $country): void;

    public function forceDelete(Country $country): void;

    /**
     * Every country a picker may offer, inactive ones included and ordered by
     * name — the form offers the active ones plus the row already chosen, the
     * list filter all of them. Shaped by {@see CountryOptionsQuery}.
     *
     * @return Collection<int, Country>
     */
    public function allForOptions(): Collection;
}
