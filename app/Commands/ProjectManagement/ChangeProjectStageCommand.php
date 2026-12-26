<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Move a project to another stage, and so to another of the six lists (owner,
 * 2026-12-22). Any stage may move to any other, forward or back
 * (`ProjectStage`); the one rule is that **leaving Completed or Cancelled is a
 * reopen**, which the actor needs the reopen permission for.
 *
 * **Unfinished tasks block a forward move** (owner, 2026-12-26):
 * {@see ProjectTaskGateGuard} refuses a move to a strictly higher-ranked
 * stage while a lower-ranked task is still open. It binds everyone, the
 * reopen rule does not lift it, and it is checked after the reopen rule so a
 * refused reopen still reads as a reopen refusal.
 *
 * The permission is passed in as a flag, not read here: a command never reads
 * the request or the signed-in user (ARCHITECTURE.md §7), and the caller — the
 * controller — is the one that knows who is acting. Stage history is the audit
 * trail: the change is an ordinary audited update.
 */
class ChangeProjectStageCommand
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectTaskGateGuard $taskGate,
    ) {}

    public function handle(Project $project, ProjectStage $to, bool $mayReopen): CommandResult
    {
        if ($project->stage === $to) {
            return CommandResult::refused(__('The project is already :stage.', ['stage' => $to->label()]));
        }

        if ($project->stage->isClosed() && ! $mayReopen) {
            return CommandResult::refused(__('A :stage project can only be moved by someone allowed to reopen projects.', [
                'stage' => $project->stage->label(),
            ]));
        }

        $blocker = $this->taskGate->blocker($project, $to);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->projects->changeStage($project, $to);

        return CommandResult::ok($project);
    }
}
