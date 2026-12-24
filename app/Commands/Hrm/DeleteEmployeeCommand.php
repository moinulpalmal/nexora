<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Support\Facades\DB;

/**
 * Soft delete: the employee moves to Deleted, keeps their code and email
 * reserved, and their account stops signing in.
 *
 * Refused while a project names them as its manager
 * ({@see EmployeeDeletionGuard}), and when that account may not be closed
 * ({@see EmployeeAccountGuard}).
 */
class DeleteEmployeeCommand
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly EmployeeAccount $account,
        private readonly EmployeeAccountGuard $guard,
        private readonly EmployeeDeletionGuard $deletionGuard,
    ) {}

    public function handle(Employee $employee): CommandResult
    {
        $blocker = $this->deletionGuard->blocker($employee) ?? $this->guard->blocker($employee, false);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        DB::transaction(function () use ($employee): void {
            $this->employees->delete($employee);

            $this->account->close($employee);
        });

        return CommandResult::ok($employee);
    }
}
