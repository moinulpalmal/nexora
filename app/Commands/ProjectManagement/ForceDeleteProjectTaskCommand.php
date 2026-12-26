<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Support\Collection;

/**
 * Delete a task for good, recording what it was first — Eloquent cannot see a
 * force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md §9.3;
 * owner, 2026-12-26).
 *
 * Nothing references a task, so there is no deletion guard (§9.14); its
 * comments and their files are part of it and go with it
 * (`project_task_comments.project_task_id` cascades), so the snapshot names
 * which files there were and the uploaded bytes — which the database cannot
 * delete — are removed from the disk once the task is gone.
 */
class ForceDeleteProjectTaskCommand
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(ProjectTask $task): CommandResult
    {
        $project = $task->project;
        $task->loadMissing(['assignee', 'comments.files']);

        /** @var Collection<int, ProjectTaskCommentFile> $files */
        $files = $task->comments->flatMap(fn (ProjectTaskComment $comment): Collection => $comment->files);
        $paths = array_values($files->map(fn (ProjectTaskCommentFile $file): string => $file->path)->all());

        $this->audits->record($project, AuditEvent::TasksChanged, [
            'task' => [
                ...ProjectTaskAudit::snapshot($task),
                'files' => array_values($files->map(fn (ProjectTaskCommentFile $file): string => $file->original_name)->all()),
            ],
        ], []);

        $this->tasks->forceDelete($task);
        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
