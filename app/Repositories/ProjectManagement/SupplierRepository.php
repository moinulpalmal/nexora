<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\SupplierData;
use App\Models\ProjectManagement\Supplier;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every suppliers table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: the model's `company` global scope sees to
 * that, so no method here takes a company (§9.10).
 */
interface SupplierRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Supplier>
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
     * @return Collection<int, Supplier>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Supplier>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many suppliers the row owns, for `Admin\DeleteCompanyCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $id): int;

    /**
     * How many suppliers the row owns, for `DeleteSupplierCategoryCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCategory(int $id): int;

    /**
     * How many suppliers name the country, for `CountryDeletionGuard` (§9.14) —
     * the first the country gains, per `App\Data\Admin\CountryData`.
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCountry(int $countryId): int;

    /**
     * Write a new supplier into the given company — the actor's selected
     * company from the form, never a value a browser sent (§9.10).
     */
    public function create(int $companyId, SupplierData $data): Supplier;

    public function update(Supplier $supplier, SupplierData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Supplier $supplier): void;

    public function restore(Supplier $supplier): void;

    public function forceDelete(Supplier $supplier): void;
}
