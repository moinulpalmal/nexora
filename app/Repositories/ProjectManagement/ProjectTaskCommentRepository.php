<?php

declare(strict_types=1);

namespace App\Repositories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;

/**
 * Every project_task_comments (and their files') read and write
 * (ARCHITECTURE.md §7). The thread itself is read through
 * `ProjectTask::comments()`, already eager-loaded by
 * {@see ProjectTaskRepository::forProject()}; this interface is only the
 * writes.
 */
interface ProjectTaskCommentRepository
{
    public function create(ProjectTask $task, ProjectTaskCommentKind $kind, ?string $body): ProjectTaskComment;

    /**
     * Only a {@see ProjectTaskCommentKind::Comment} entry may ever reach this —
     * the command checks {@see ProjectTaskCommentKind::isDeletable()} first.
     */
    public function delete(ProjectTaskComment $comment): void;

    /**
     * Attach a stored file's metadata to a comment.
     */
    public function attachFile(ProjectTaskComment $comment, string $originalName, string $path, string $mime, int $size): void;
}
