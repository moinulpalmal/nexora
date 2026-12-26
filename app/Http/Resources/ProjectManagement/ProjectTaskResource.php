<?php

declare(strict_types=1);

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\ProjectTaskCommentFile;
use App\Queries\ProjectManagement\ProjectTasksQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One task as the Project Details page reads it, with its durable assignee and
 * its thread (owner, 2026-12-26). The `can_*` flags a reader may act with are
 * not this resource's — they depend on who is asking, so
 * {@see ProjectTasksQuery} adds them, as
 * {@see TenderDocumentResource} leaves `can_upload` to its query.
 *
 * @mixin ProjectTask
 */
class ProjectTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'remarks' => $this->remarks,
            'deadline' => $this->deadline->format('Y-m-d'),
            'stage' => ['value' => $this->stage->value, 'label' => $this->stage->label()],
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'overdue' => $this->overdue,
            'assignee' => [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
                'employee_code' => $this->assignee->employee_code,
            ],
            'project_member_id' => $this->project_member_id,
            'member_active' => $this->project_member_id !== null && (bool) $this->member?->isActive(),
            'comments' => $this->comments->map(fn (ProjectTaskComment $comment): array => [
                'id' => $comment->id,
                'kind' => $comment->kind->value,
                'body' => $comment->body,
                'author' => $comment->insertedBy?->name,
                'inserted_by' => $comment->inserted_by,
                'created_at' => $comment->created_at?->toIso8601String(),
                'files' => $comment->files->map(fn (ProjectTaskCommentFile $file): array => [
                    'id' => $file->id,
                    'original_name' => $file->original_name,
                    'mime' => $file->mime,
                    'size' => $file->size,
                    'viewable' => $file->isViewable(),
                ])->values()->all(),
            ])->values()->all(),
        ];
    }
}
