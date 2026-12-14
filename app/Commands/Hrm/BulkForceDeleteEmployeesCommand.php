<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;

/**
 * Permanently delete the ticked employees (Deleted tab), one at a time through
 * {@see ForceDeleteEmployeeCommand} so each is guarded and recorded
 * (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteEmployeesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly ForceDeleteEmployeeCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->employees->trashedByIds($ids),
            fn (Employee $employee): CommandResult => $this->forceDelete->handle($employee),
            fn (Employee $employee): string => $employee->employee_code,
        );
    }
}
