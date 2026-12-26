<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Assign a task to a member of a project's team, with a deadline (owner,
 * 2026-12-26).
 *
 * Refused unless the project is open to writes and the assignee and the
 * deadline pass {@see ProjectTaskGuard::dataBlocker()} — a new task has no
 * previous deadline, so no extension reason is ever needed to create one. The
 * task is recorded on the *project's* history as a `tasks-changed` entry
 * (ARCHITECTURE.md §9.3). The assignee is told once it is saved (§9.7).
 */
class CreateProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly ProjectTaskNotifier $notifier,
    ) {}

    public function handle(Project $project, ProjectMember $member, ProjectTaskData $data, ?User $actor = null): CommandResult
    {
        $blocker = $this->guard->stageBlocker($project)
            ?? $this->guard->dataBlocker($project, $member, $data, previousDeadline: null, extensionReason: null);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $task = DB::transaction(function () use ($project, $member, $data): ProjectTask {
            // The member was resolved with its employee eager loaded
            // (`ProjectTaskStoreRequest::member()`), so the new row's durable
            // assignee is set from it directly rather than reloaded from the
            // database (owner, 2026-12-26).
            $task = $this->tasks->create($project, $member, $data)->setRelation('assignee', $member->employee);

            $this->audits->record($project, AuditEvent::TasksChanged, [], ['task' => ProjectTaskAudit::snapshot($task)]);

            return $task;
        });

        $this->notifier->assigned($task->setRelation('project', $project)->setRelation('member', $member), $actor);

        return CommandResult::ok($task);
    }
}
