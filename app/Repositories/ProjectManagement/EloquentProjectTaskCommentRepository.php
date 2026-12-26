<?php

declare(strict_types=1);

namespace App\Repositories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;

/**
 * The project_task_comments table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3). Ordinary comments are not audited;
 * only a deletion is, which the command records on the project itself.
 */
class EloquentProjectTaskCommentRepository implements ProjectTaskCommentRepository
{
    public function create(ProjectTask $task, ProjectTaskCommentKind $kind, ?string $body): ProjectTaskComment
    {
        $comment = new ProjectTaskComment(['body' => $body]);
        $comment->project_task_id = $task->id;
        $comment->company_id = $task->company_id;
        $comment->kind = $kind;
        $comment->save();

        return $comment;
    }

    public function delete(ProjectTaskComment $comment): void
    {
        $comment->delete();
    }

    public function attachFile(ProjectTaskComment $comment, string $originalName, string $path, string $mime, int $size): void
    {
        $comment->files()->create([
            'company_id' => $comment->company_id,
            'original_name' => $originalName,
            'path' => $path,
            'mime' => $mime,
            'size' => $size,
        ]);
    }
}
