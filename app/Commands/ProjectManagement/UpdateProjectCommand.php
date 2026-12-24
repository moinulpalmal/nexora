<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectData;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Edit a project.
 *
 * Refused once its life has ended: a Completed or Cancelled project is read-only
 * until it is reopened (owner, 2026-12-22). Refused too when the new manager is
 * already a member of its team — the manager leads the team and is not also on
 * it (owner, 2026-12-23). Both are guards and not gates, so they bind a super
 * admin too (ARCHITECTURE.md §9.1).
 */
class UpdateProjectCommand
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectTeamGuard $teamGuard,
    ) {}

    public function handle(Project $project, ProjectData $data): CommandResult
    {
        if ($project->stage->isClosed()) {
            return CommandResult::refused(__('A :stage project cannot be edited. Reopen it first by moving it to another stage.', [
                'stage' => $project->stage->label(),
            ]));
        }

        $blocker = $this->teamGuard->managerOnTeamBlocker($project, $data->manager_employee_id);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->projects->update($project, $data);

        return CommandResult::ok($project);
    }
}
