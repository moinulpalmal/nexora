<?php

declare(strict_types=1);

namespace App\Repositories\ProjectManagement;

use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;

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
        // Assigned one by one: nothing on the file is mass-assignable, as on
        // a tender document's file.
        $file = new ProjectTaskCommentFile;
        $file->project_task_comment_id = $comment->id;
        $file->company_id = $comment->company_id;
        $file->original_name = $originalName;
        $file->path = $path;
        $file->mime = $mime;
        $file->size = $size;
        $file->save();
    }
}
