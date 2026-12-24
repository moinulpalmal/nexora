<?php

namespace App\Queries\ProjectManagement;

use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Project;
use App\Repositories\Hrm\EmployeeRepository;
use App\Repositories\ProjectManagement\ProjectMemberRepository;

/**
 * The employees the Add members dialog's combobox offers (ARCHITECTURE.md §8.5):
 * the value, the name, the employee ID as a hint and the designation a new row's
 * role starts with. Active employees of the selected company only, without the
 * project's manager and without people already on its team.
 */
class ProjectMemberOptionsQuery
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly ProjectMemberRepository $members,
    ) {}

    /**
     * @return list<array{value: int, label: string, hint: string, designation: string}>
     */
    public function handle(Project $project): array
    {
        $excluded = [$project->manager_employee_id, ...$this->members->employeeIdsIn($project)];

        return array_values($this->employees->activeForMemberOptions()
            ->reject(fn (Employee $employee): bool => in_array($employee->id, $excluded, true))
            ->map(fn (Employee $employee): array => [
                'value' => $employee->id,
                'label' => $employee->name,
                'hint' => $employee->employee_code,
                'designation' => $employee->designation->name,
            ])
            ->all());
    }
}
