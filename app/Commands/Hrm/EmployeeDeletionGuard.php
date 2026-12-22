<?php

namespace App\Commands\Hrm;

use App\Models\Hrm\Employee;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * The one rule that refuses an employee's deletion (ARCHITECTURE.md §9.14): a
 * project still names them as its manager. It sits beside the four delete
 * commands that need it, so none of them can be reached without it.
 *
 * Not to be confused with {@see EmployeeAccountGuard}, which protects the
 * employee's sign-in account (§9.1); both bind a super admin too.
 */
class EmployeeDeletionGuard
{
    public function __construct(private readonly ProjectRepository $projects) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted projects included (§9.14).
     */
    public function blocker(Employee $employee): ?string
    {
        $count = $this->projects->countManagedBy($employee->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Manages one project. Give it another manager first, or deactivate this employee instead.'
                .'|[2,*] Manages :count projects. Give them another manager first, or deactivate this employee instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
