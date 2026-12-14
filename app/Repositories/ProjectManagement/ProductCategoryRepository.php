<?php

namespace App\Repositories\ProjectManagement;

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Data\ProjectManagement\ProductCategoryData;
use App\Models\ProjectManagement\ProductCategory;
use App\Queries\ProjectManagement\ProductCategoryOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every productcategories table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: the model's `company` global scope sees to
 * that, so no method here takes a company (§9.10).
 */
interface ProductCategoryRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, ProductCategory>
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
     * @return Collection<int, ProductCategory>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, ProductCategory>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many productcategories the row owns, for `Admin\DeleteCompanyCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $id): int;

    /**
     * Every product categorys row a picker may offer, inactive ones included and ordered
     * by name — the form offers the active ones plus the row already chosen,
     * the list filter all of them. Shaped by {@see ProductCategoryOptionsQuery}.
     *
     * @return Collection<int, ProductCategory>
     */
    public function allForOptions(): Collection;

    /**
     * The codes and names already taken in the company, each lower- or
     * upper-cased for comparison and **including deleted rows** — what
     * {@see AddProductCategoryStarterSetCommand}
     * needs to stay additive.
     *
     * @return array{codes: array<string, true>, names: array<string, true>}
     */
    public function takenNamesIn(int $companyId): array;

    /**
     * Write a new category into the given company — the actor's selected
     * company from the form, never a value a browser sent (§9.10).
     */
    public function create(int $companyId, ProductCategoryData $data): ProductCategory;

    public function update(ProductCategory $category, ProductCategoryData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(ProductCategory $category): void;

    public function restore(ProductCategory $category): void;

    public function forceDelete(ProductCategory $category): void;
}
