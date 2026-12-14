<?php

namespace App\Repositories\Hrm;

use App\Data\Hrm\DesignationData;
use App\Models\Hrm\Designation;
use App\Queries\Hrm\DesignationOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every designations table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface DesignationRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Designation>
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
     * @return Collection<int, Designation>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Designation>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * Every designations row a picker may offer, inactive ones included and ordered
     * by name — the form offers the active ones plus the row already chosen,
     * the list filter all of them. Shaped by {@see DesignationOptionsQuery}.
     *
     * @return Collection<int, Designation>
     */
    public function allForOptions(): Collection;

    /**
     * Write a new designation. Group-wide: no company is stamped (§9.10).
     */
    public function create(DesignationData $data): Designation;

    public function update(Designation $designation, DesignationData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Designation $designation): void;

    public function restore(Designation $designation): void;

    public function forceDelete(Designation $designation): void;
}
