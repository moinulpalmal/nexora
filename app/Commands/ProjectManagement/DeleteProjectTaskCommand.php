<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectTask;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Move a task into Deleted, with its thread and files (owner, 2026-12-26). A
 * soft delete: nothing is lost until it is permanently deleted. Refused unless
 * the project is open to writes. What it was stays in the project's history.
 *
 * Nothing references a task, so there is no deletion guard of its own (§9.14)
 * — it is part of its project, as a tender document is.
 */
class DeleteProjectTaskCommand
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

        DB::transaction(function () use ($project, $task): void {
            $task->loadMissing('assignee');
            $before = ProjectTaskAudit::snapshot($task);

            $this->tasks->delete($task);

            $this->audits->record($project, AuditEvent::TasksChanged, ['task' => $before], []);
        });

        return CommandResult::ok();
    }
}
