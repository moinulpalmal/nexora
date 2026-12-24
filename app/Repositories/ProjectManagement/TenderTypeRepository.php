<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderTypeData;
use App\Models\ProjectManagement\TenderType;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every tendertypes table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface TenderTypeRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, TenderType>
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
     * @return Collection<int, TenderType>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, TenderType>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * Every tender type a picker may offer, inactive ones included and ordered
     * by name. Shaped by `TenderTypeOptionsQuery`.
     *
     * @return Collection<int, TenderType>
     */
    public function allForOptions(): Collection;

    /**
     * Write a new tenderType. Group-wide: no company is stamped (§9.10).
     */
    public function create(TenderTypeData $data): TenderType;

    public function update(TenderType $tenderType, TenderTypeData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(TenderType $tenderType): void;

    public function restore(TenderType $tenderType): void;

    public function forceDelete(TenderType $tenderType): void;
}
