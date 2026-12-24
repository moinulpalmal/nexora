<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectMemberRepository;

/**
 * The rules a project's team is held to (owner, 2026-12-23), written once so
 * the three team commands, the project's own edit and its form request cannot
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
     * Someone already on the team cannot be made its manager without leaving
     * it first (owner, 2026-12-23: refused, not swapped).
     */
    public function managerOnTeamBlocker(Project $project, int $newManagerId): ?string
    {
        if (in_array($newManagerId, $this->members->employeeIdsIn($project), true)) {
            return __('This person is a member of the project. Remove them from the team first.');
        }

        return null;
    }
}
