<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\CertificationCategoryData;
use App\Models\ProjectManagement\CertificationCategory;
use App\Queries\ProjectManagement\CertificationCategoryOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every certificationcategories table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface CertificationCategoryRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, CertificationCategory>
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
     * @return Collection<int, CertificationCategory>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, CertificationCategory>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * Every certification categorys row a picker may offer, inactive ones included and ordered
     * by name — the form offers the active ones plus the row already chosen,
     * the list filter all of them. Shaped by {@see CertificationCategoryOptionsQuery}.
     *
     * @return Collection<int, CertificationCategory>
     */
    public function allForOptions(): Collection;

    /**
     * Write a new category. Group-wide: no company is stamped (§9.10).
     */
    public function create(CertificationCategoryData $data): CertificationCategory;

    public function update(CertificationCategory $category, CertificationCategoryData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(CertificationCategory $category): void;

    public function restore(CertificationCategory $category): void;

    public function forceDelete(CertificationCategory $category): void;
}
