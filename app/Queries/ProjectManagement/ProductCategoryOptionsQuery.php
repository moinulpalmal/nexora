<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * The product categorys a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class ProductCategoryOptionsQuery
{
    public function __construct(private readonly ProductCategoryRepository $productCategories) {}

    /**
     * The active categories only, without a status — for the tender product
     * dialog's first combobox (owner, 2026-12-26).
     *
     * An inactive category is left out rather than marked, because the product
     * lookup behind it returns active products only and would answer it with an
     * empty menu. The category of the line being edited is added by the dialog
     * from the line itself, so the form is never blank.
     *
     * @return list<array{value: int, label: string, hint: string}>
     */
    public function activeOnly(): array
    {
        return array_values($this->productCategories->allForOptions()
            ->filter(fn (ProductCategory $category): bool => $category->isActive())
            ->map(fn (ProductCategory $category): array => [
                'value' => $category->id,
                'label' => $category->name,
                'hint' => $category->code,
            ])
            ->all());
    }

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->productCategories->allForOptions()
            ->map(fn (ProductCategory $category): array => [
                'value' => $category->id,
                'label' => $category->name,
                'hint' => $category->code,
                'status' => $category->status->value,
            ])
            ->all());
    }
}
