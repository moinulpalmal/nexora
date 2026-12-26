<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProductData;
use App\Models\ProjectManagement\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every products table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: the model's `company` global scope sees to
 * that, so no method here takes a company (§9.10).
 */
interface ProductRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * The active products of one category whose name or code contains the term,
     * for the tender product dialog's two-step picker (owner, 2026-12-26).
     *
     * A blank term returns the first `$limit` by name. The selected company's
     * rows only — the `company` global scope stays on, unlike a deletion guard's
     * count, because this answers "what may this person choose?" (§9.10).
     *
     * @return Collection<int, Product>
     */
    public function searchInCategory(int $categoryId, string $query, int $limit = 50): Collection;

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
     * @return Collection<int, Product>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Product>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many products the row owns, for `Admin\DeleteCompanyCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $id): int;

    /**
     * How many products the row owns, for `DeleteProductCategoryCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCategory(int $id): int;

    /**
     * Write a new product into the given company — the actor's selected
     * company from the form, never a value a browser sent (§9.10).
     */
    public function create(int $companyId, ProductData $data): Product;

    public function update(Product $product, ProductData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Product $product): void;

    public function restore(Product $product): void;

    public function forceDelete(Product $product): void;

    /**
     * Every live product of the selected company, inactive ones included and
     * marked by their status, each with its category — what the tender
     * product dialog's combobox is built from.
     *
     * @return Collection<int, Product>
     */
    public function allForOptions(): Collection;
}
