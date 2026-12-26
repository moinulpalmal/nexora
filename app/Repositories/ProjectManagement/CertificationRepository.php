<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\CertificationData;
use App\Models\ProjectManagement\Certification;
use App\Queries\ProjectManagement\CertificationOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every certifications table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * The table is group-wide, so nothing here is scoped to a company (§9.10).
 */
interface CertificationRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Certification>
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
     * @return Collection<int, Certification>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Certification>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many certifications the row owns, for `DeleteCertificationCategoryCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCategory(int $id): int;

    /**
     * Write a new certification. Group-wide: no company is stamped (§9.10).
     */
    public function create(CertificationData $data): Certification;

    public function update(Certification $certification, CertificationData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Certification $certification): void;

    public function restore(Certification $certification): void;

    public function forceDelete(Certification $certification): void;

    /**
     * Every certification a picker may offer, inactive ones included and
     * ordered by name — the form offers the active ones plus the row already
     * chosen, the list filter all of them. Shaped by {@see CertificationOptionsQuery}.
     *
     * @return Collection<int, Certification>
     */
    public function allForOptions(): Collection;
}
