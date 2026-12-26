<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Accept or return a task's report (owner, 2026-12-26). Only the project's
 * manager may review one ({@see ProjectTaskGuard::reviewBlocker()}), and only
 * while the project is open to writes. Accepting marks the task `completed` —
 * the only status that clears it from the stage gate; returning it keeps the
 * reason as its own entry in the thread and sends it back to the assignee.
 * The assignee is told, best effort.
 */
class ReviewProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskCommentRepository $comments,
        private readonly ProjectTaskGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly ProjectTaskNotifier $notifier,
    ) {}

    public function handle(ProjectTask $task, bool $accept, ?string $reason, ?User $actor): CommandResult
    {
        $project = $task->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->reviewBlocker($project, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        if (! $accept && ($reason === null || trim($reason) === '')) {
            return CommandResult::refused(__('A returned task needs a reason.'));
        }

        $previousStatus = $task->status;

        DB::transaction(function () use ($project, $task, $accept, $reason, $previousStatus): void {
            if ($accept) {
                $this->tasks->setStatus($task, ProjectTaskStatus::Completed);
            } else {
                $this->tasks->setStatus($task, ProjectTaskStatus::Returned);
                $this->comments->create($task, ProjectTaskCommentKind::Returned, $reason);
            }

            $new = ['task' => $task->name, 'status' => $task->status->label()];

            if (! $accept) {
                $new['reason'] = $reason;
            }

            $this->audits->record($project, AuditEvent::TasksChanged, [
                'task' => $task->name,
                'status' => $previousStatus->label(),
            ], $new);
        });

        $this->notifier->reviewed($task, $accept, $actor);

        return CommandResult::ok($task);
    }
}
