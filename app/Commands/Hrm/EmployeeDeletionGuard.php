<?php

namespace App\Commands\Hrm;

use App\Models\Hrm\Employee;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * The rules that refuse an employee's deletion (ARCHITECTURE.md §9.14): a
 * project still names them as its manager, or they are on a project's team
 * (owner, 2026-12-23). It sits beside the four delete commands that need it,
 * so none of them can be reached without it.
 *
 * Not to be confused with {@see EmployeeAccountGuard}, which protects the
 * employee's sign-in account (§9.1); both bind a super admin too.
 */
class EmployeeDeletionGuard
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectMemberRepository $members,
    ) {}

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

        $teams = $this->members->countForEmployee($employee->id);

        if ($teams > 0) {
            return trans_choice(
                '{1} Is a member of one project team. Remove them from it first, or deactivate this employee instead.'
                .'|[2,*] Is a member of :count project teams. Remove them from those teams first, or deactivate this employee instead.',
                $teams,
                ['count' => $teams],
            );
        }

        return null;
    }
}
