<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;

/**
 * Bring a soft-deleted employee back.
 *
 * The account stays closed: re-opening it needs a new temporary password,
 * which only the form can supply — so the screen says so in its toast.
 */
class RestoreEmployeeCommand
{
    public function __construct(private readonly EmployeeRepository $employees) {}

    public function handle(Employee $employee): CommandResult
    {
        $this->employees->restore($employee);

        return CommandResult::ok($employee);
    }
}
