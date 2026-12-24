<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;

/**
 * The supplier categorys a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class SupplierCategoryOptionsQuery
{
    public function __construct(private readonly SupplierCategoryRepository $supplierCategories) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->supplierCategories->allForOptions()
            ->map(fn (SupplierCategory $category): array => [
                'value' => $category->id,
                'label' => $category->name,
                'hint' => $category->code,
                'status' => $category->status->value,
            ])
            ->all());
    }
}
