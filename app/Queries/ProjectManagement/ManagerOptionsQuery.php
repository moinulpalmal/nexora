<?php

namespace App\Queries\ProjectManagement;

use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;

/**
 * The employees a project's manager combobox offers (ARCHITECTURE.md §8.5): the
 * value, the name, the employee ID as a hint, and the status so an inactive
 * employee can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a project whose
 * manager was later deactivated still shows them; the dialog offers only active
 * ones for a new choice.
 */
class ManagerOptionsQuery
{
    public function __construct(private readonly EmployeeRepository $employees) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->employees->allForManagerOptions()
            ->map(fn (Employee $employee): array => [
                'value' => $employee->id,
                'label' => $employee->name,
                'hint' => $employee->employee_code,
                'status' => $employee->status->value,
            ])
            ->all());
    }
}
