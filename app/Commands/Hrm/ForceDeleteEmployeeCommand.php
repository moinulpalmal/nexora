<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Delete for good, recording who the employee was first. The account is closed
 * and stays in Admin, unlinked.
 *
 * Refused while a project names them as its manager, deleted projects
 * included ({@see EmployeeDeletionGuard}), and when that account may not be
 * closed ({@see EmployeeAccountGuard}).
 */
class ForceDeleteEmployeeCommand
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly EmployeeAccount $account,
        private readonly EmployeeAccountGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly EmployeeDeletionGuard $deletionGuard,
    ) {}

    public function handle(Employee $employee): CommandResult
    {
        $blocker = $this->deletionGuard->blocker($employee) ?? $this->guard->blocker($employee, false);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        DB::transaction(function () use ($employee): void {
            $this->account->close($employee);

            $this->audits->record($employee, AuditEvent::ForceDeleted, [
                'employee_code' => $employee->employee_code,
                'name' => $employee->name,
                'email' => $employee->email,
                'company_id' => $employee->company_id,
                'user_id' => $employee->user_id,
            ]);

            $this->employees->forceDelete($employee);
        });

        return CommandResult::ok();
    }
}
