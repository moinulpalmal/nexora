<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\Admin\AuditEvent;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Change a task — its name, description, remarks, assignee or deadline —
 * under the rules of {@see CreateProjectTaskCommand} (owner, 2026-12-26).
 * Saving nothing new records nothing; the project's history keeps before and
 * after. **Moving the deadline later is an extension**: the reason is kept as
 * its own entry in the task's thread, in the same transaction as the write.
 * A new assignee is told once it is saved (ARCHITECTURE.md §9.7).
 */
class UpdateProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskCommentRepository $comments,
        private readonly ProjectTaskGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly ProjectTaskNotifier $notifier,
    ) {}

    public function handle(ProjectTask $task, ProjectMember $member, ProjectTaskData $data, ?string $extensionReason, ?User $actor = null): CommandResult
    {
        $project = $task->project;
        $previousDeadline = $task->deadline->toDateString();
        $blocker = $this->guard->stageBlocker($project)
            ?? $this->guard->dataBlocker($project, $member, $data, $previousDeadline, $extensionReason);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $reassigned = (int) $task->project_member_id !== (int) $member->id;

        DB::transaction(function () use ($project, $task, $member, $data, $previousDeadline, $extensionReason): void {
            $task->loadMissing('assignee');
            $before = ProjectTaskAudit::snapshot($task);

            $this->tasks->update($task, $member, $data);

            // As `CreateProjectTaskCommand`: the member's employee is already
            // eager loaded, so the refreshed assignee is set from it rather
            // than reloaded from the database.
            $task->setRelation('assignee', $member->employee);

            $this->audits->recordChange($project, AuditEvent::TasksChanged, ['task' => $before], ['task' => ProjectTaskAudit::snapshot($task)]);

            if ($data->deadline > $previousDeadline) {
                $this->comments->create($task, ProjectTaskCommentKind::Extension, $extensionReason);
            }
        });

        if ($reassigned) {
            $this->notifier->assigned($task->setRelation('member', $member), $actor);
        }

        return CommandResult::ok($task);
    }
}
