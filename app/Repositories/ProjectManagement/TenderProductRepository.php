<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderProductData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use Illuminate\Support\Collection;

/**
 * Every tender_products table read and write (ARCHITECTURE.md §7).
 *
 * Reads are the selected company's through the model's `company` scope, except
 * the two counts that answer a deletion guard, which remove every scope
 * ({@see self::countUsingProduct()}, {@see self::countUsingUnit()}).
 */
interface TenderProductRepository
{
    /**
     * A project's lines in the order they were added, each with its product (and
     * the product's category) and its unit.
     *
     * @return Collection<int, TenderProduct>
     */
    public function forProject(Project $project): Collection;

    public function create(Project $project, TenderProductData $data): TenderProduct;

    public function update(TenderProduct $line, TenderProductData $data): void;

    public function delete(TenderProduct $line): void;

    /**
     * How many lines name the product, for `ProductDeletionGuard` (§9.14) —
     * every scope removed.
     */
    public function countUsingProduct(int $productId): int;

    /**
     * How many lines are counted in the unit, for `UnitDeletionGuard` (§9.14) —
     * every scope removed.
     */
    public function countUsingUnit(int $unitId): int;
}
