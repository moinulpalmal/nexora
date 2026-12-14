<?php

namespace App\Queries\Hrm;

use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * The departments a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class DepartmentOptionsQuery
{
    public function __construct(private readonly DepartmentRepository $departments) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->departments->allForOptions()
            ->map(fn (Department $department): array => [
                'value' => $department->id,
                'label' => $department->name,
                'hint' => $department->code,
                'status' => $department->status->value,
            ])
            ->all());
    }
}
