<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectData;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;

/**
 * Edit a project.
 *
 * Refused once its life has ended: a Completed or Cancelled project is read-only
 * until it is reopened (owner, 2026-12-22). Refused too when the new manager is
 * already a member of its team — the manager leads the team and is not also on
 * it (owner, 2026-12-23) — or when the dates being saved would leave a task's
 * deadline outside them (owner, 2026-12-26): a project's dates and its tasks'
 * deadlines can never disagree, so the task has to be moved first. Each is a
 * guard and not a gate, so it binds a super admin too (ARCHITECTURE.md §9.1).
 */
class UpdateProjectCommand
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectTeamGuard $teamGuard,
        private readonly ProjectTaskRepository $tasks,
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

        $outside = $this->tasks->countOutsideDates($project, $data->start_date, $data->end_date);

        if ($outside > 0) {
            return CommandResult::refused(trans_choice(
                ':count task has a deadline outside these dates. Move it first.|:count tasks have a deadline outside these dates. Move them first.',
                $outside,
                ['count' => $outside],
            ));
        }

        $this->projects->update($project, $data);

        return CommandResult::ok($project);
    }
}
