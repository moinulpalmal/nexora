<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;

/**
 * Delete the ticked employees (Active tab), one at a time through
 * {@see DeleteEmployeeCommand} so each is guarded and audited
 * (ARCHITECTURE.md §8.6).
 */
class BulkDeleteEmployeesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly DeleteEmployeeCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->employees->activeByIds($ids),
            fn (Employee $employee): CommandResult => $this->delete->handle($employee),
            fn (Employee $employee): string => $employee->employee_code,
        );
    }
}
