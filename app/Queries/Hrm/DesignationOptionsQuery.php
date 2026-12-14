<?php

namespace App\Queries\Hrm;

use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * The designations a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class DesignationOptionsQuery
{
    public function __construct(private readonly DesignationRepository $designations) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->designations->allForOptions()
            ->map(fn (Designation $designation): array => [
                'value' => $designation->id,
                'label' => $designation->name,
                'hint' => $designation->code,
                'status' => $designation->status->value,
            ])
            ->all());
    }
}
