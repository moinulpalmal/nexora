<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;

/**
 * The certification categorys a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class CertificationCategoryOptionsQuery
{
    public function __construct(private readonly CertificationCategoryRepository $certificationCategories) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->certificationCategories->allForOptions()
            ->map(fn (CertificationCategory $category): array => [
                'value' => $category->id,
                'label' => $category->name,
                'hint' => $category->code,
                'status' => $category->status->value,
            ])
            ->all());
    }
}
