<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Repositories\ProjectManagement\ProjectMemberRepository;

/**
 * The rules a project's team is held to (owner, 2026-12-23), written once so
 * the team commands, the project's own edit and its form request cannot
 * word them differently. Each is a guard and not a gate, so it binds a super
 * admin too (ARCHITECTURE.md §9.1).
 *
 * Each method answers with the sentence that names what blocks the write, or
 * `null` when it may go ahead.
 */
class ProjectTeamGuard
{
    public function __construct(private readonly ProjectMemberRepository $members) {}

    /**
     * A Completed or Cancelled project is read-only until it is reopened, and
     * so is its team — as the project's own edit is
     * ({@see UpdateProjectCommand}).
     */
    public function closedBlocker(Project $project): ?string
    {
        if ($project->stage->isClosed()) {
            return __('The team of a :stage project cannot be changed. Reopen it first by moving it to another stage.', [
                'stage' => $project->stage->label(),
            ]);
        }

        return null;
    }

    /**
     * The manager leads the team; they are not also a member of it.
     */
    public function leaderIsNotMemberBlocker(Project $project, int $employeeId): ?string
    {
        if ($project->manager_employee_id === $employeeId) {
            return __('The project manager leads the team and cannot also be a member.');
        }

        return null;
    }

    /**
     * Someone **actively** on the team cannot be made its manager without
     * leaving it first (owner, 2026-12-23: refused, not swapped). A
     * deactivated member no longer counts (owner, 2026-12-26).
     */
    public function managerOnTeamBlocker(Project $project, int $newManagerId): ?string
    {
        if (in_array($newManagerId, $this->members->activeEmployeeIdsIn($project), true)) {
            return __('This person is a member of the project. Remove them from the team first.');
        }

        return null;
    }

    /**
     * Whether deactivating `$member` may go ahead with the chosen
     * `$successor` (owner, 2026-12-26): no successor is needed unless the
     * member carries open tasks or a tender-document responsibility: an
     * empty team of candidates is refused differently from nobody having
     * been chosen yet, and a chosen successor must be another **active**
     * member of the *same* project.
     */
    public function successorBlocker(Project $project, ProjectMember $member, ?ProjectMember $successor, bool $transferNeeded, int $openTasks, int $responsibleFor): ?string
    {
        if (! $transferNeeded) {
            return null;
        }

        if ($successor === null) {
            if ($this->members->otherActiveMembers($project, $member->id)->isEmpty()) {
                return __('Add another active member to the team before deactivating this one.');
            }

            return $this->transferSummary($openTasks, $responsibleFor);
        }

        if ($successor->id === $member->id || (int) $successor->project_id !== (int) $project->id || ! $successor->isActive()) {
            return __('Choose another active member of this project\'s team to take over.');
        }

        return null;
    }

    /**
     * "Choose who takes over 3 open tasks and 2 tender documents." — named so
     * the refusal reads like the deletion-guard sentences of §9.14.
     */
    private function transferSummary(int $openTasks, int $responsibleFor): string
    {
        $parts = array_filter([
            $openTasks > 0 ? trans_choice(':count open task|:count open tasks', $openTasks, ['count' => $openTasks]) : null,
            $responsibleFor > 0 ? trans_choice(':count tender document|:count tender documents', $responsibleFor, ['count' => $responsibleFor]) : null,
        ]);

        return __('Choose who takes over :what.', ['what' => implode(' and ', $parts)]);
    }
}
