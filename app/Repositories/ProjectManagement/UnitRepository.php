<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\UnitData;
use App\Models\ProjectManagement\Unit;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every units table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface UnitRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Unit>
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
     * @return Collection<int, Unit>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Unit>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * Write a new unit. Group-wide: no company is stamped (§9.10).
     */
    public function create(UnitData $data): Unit;

    public function update(Unit $unit, UnitData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Unit $unit): void;

    public function restore(Unit $unit): void;

    public function forceDelete(Unit $unit): void;

    /**
     * Every live unit, inactive ones included and marked by their status —
     * what the tender product dialog's combobox is built from.
     *
     * @return Collection<int, Unit>
     */
    public function allForOptions(): Collection;
}
