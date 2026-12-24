<?php

namespace App\Commands\Hrm;

use App\Models\Hrm\Designation;
use App\Repositories\Hrm\EmployeeRepository;

/**
 * The one rule that refuses a designation's deletion (ARCHITECTURE.md §9.14). It
 * sits beside the four commands that need it — delete, permanent delete and the
 * two bulk verbs — rather than in any one of them, so none of them can be
 * reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too, which is why it
 * is here and not a policy (§9.1).
 */
class DesignationDeletionGuard
{
    public function __construct(private readonly EmployeeRepository $employees) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted employees included (§9.14): a designation is shared by the whole group, and a deleted employee still points here.
     */
    public function blocker(Designation $designation): ?string
    {
        $count = $this->employees->countWithDesignation($designation->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Used by one employee. Move them to another designation, or deactivate this one instead.'
                .'|[2,*] Used by :count employees. Move them to another designation, or deactivate this one instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
