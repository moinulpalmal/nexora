<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectTask;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Bring a soft-deleted task back to the project's list (owner, 2026-12-26).
 * Refused unless the project is open to writes, as every other write on it.
 */
class RestoreProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectTask $task): CommandResult
    {
        $project = $task->project;
        $blocker = $this->guard->stageBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->tasks->restore($task);

        $this->audits->record($project, AuditEvent::TasksChanged, [], ['task' => ProjectTaskAudit::snapshot($task->loadMissing('assignee'))]);

        return CommandResult::ok($task);
    }
}
