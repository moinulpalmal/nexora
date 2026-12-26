<?php

namespace App\Commands\ProjectManagement;

use App\Models\Admin\Role;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectMemberRepository;

/**
 * Who may add and remove the files of a tender document (owner, 2026-12-23).
 * The `upload` permission is the route's; this is the second lock:
 *
 * - a document with someone responsible: that member or the project's manager;
 * - a document with nobody responsible: the manager or any member of the team.
 *
 * An actor is matched to the team through the employee their account is linked
 * to (`employees.user_id`); an account with no employee is refused.
 *
 * **A super admin passes** (owner, 2026-12-23: reversing the first answer, which
 * had this rule bind a super admin too, ARCHITECTURE.md §9.1) — they need not be
 * on the team. The upload is still written on the project's history under their
 * name, and the Upcoming-only rule ({@see TenderDocumentGuard::stageBlocker()})
 * still binds them.
 */
class TenderDocumentUploadGuard
{
    public function __construct(private readonly ProjectMemberRepository $members) {}

    public function blocker(TenderDocument $document, ?User $actor): ?string
    {
        if ($this->allows($document, $actor)) {
            return null;
        }

        $responsible = $document->member?->employee?->name;

        return $responsible !== null
            ? __('Only :name, who is responsible for this document, or the project manager can change its files.', ['name' => $responsible])
            : __('Only the project manager or a member of the team can change the files of this document.');
    }

    public function allows(TenderDocument $document, ?User $actor): bool
    {
        if ($actor?->hasRole(Role::SUPER_ADMIN)) {
            return true;
        }

        $employeeId = $actor?->employee?->id;

        if ($employeeId === null) {
            return false;
        }

        $project = $document->project;

        if ($project->manager_employee_id === $employeeId) {
            return true;
        }

        if ($document->project_member_id !== null) {
            return $document->member?->employee_id === $employeeId;
        }

        return in_array($employeeId, $this->members->activeEmployeeIdsIn($project), true);
    }
}
