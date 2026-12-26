<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\Admin\Role;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;

/**
 * Delete one ordinary comment from a task's thread (owner, 2026-12-26). Only
 * a {@see ProjectTaskCommentKind::Comment} entry
 * may ever be deleted — a report, a return reason or an extension reason is
 * permanent. Open to the comment's own author or the project's manager (a
 * super admin may always). **This is the one deletion the thread audits**
 * (ARCHITECTURE.md §9.3): it is recorded on the project, because erasing part
 * of an otherwise-unaudited record has to be traceable.
 */
class DeleteProjectTaskCommentCommand
{
    public function __construct(
        private readonly ProjectTaskCommentRepository $comments,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectTaskComment $comment, ?User $actor): CommandResult
    {
        if (! $comment->kind->isDeletable()) {
            return CommandResult::refused(__('Only a comment can be deleted.'));
        }

        $task = $comment->task;
        $project = $task->project;

        if (! $actor?->hasRole(Role::SUPER_ADMIN)
            && $comment->inserted_by !== $actor?->id
            && $project->manager_employee_id !== $actor?->employee?->id) {
            return CommandResult::refused(__('Only the author or the project manager can delete this comment.'));
        }

        $comment->loadMissing(['files', 'insertedBy']);
        $paths = array_values($comment->files->map(fn (ProjectTaskCommentFile $file): string => $file->path)->all());

        $this->audits->record($project, AuditEvent::TaskCommentDeleted, [], [
            'task' => $task->name,
            'author' => $comment->insertedBy?->name,
            'body' => $comment->body,
        ]);

        $this->comments->delete($comment);
        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
