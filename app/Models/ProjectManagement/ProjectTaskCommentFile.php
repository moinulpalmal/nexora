<?php

declare(strict_types=1);

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Models\User;
use App\Observers\ActorObserver;
use Database\Factories\ProjectManagement\ProjectTaskCommentFileFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One file attached to a task thread entry (owner, 2026-12-26), shaped on
 * {@see TenderDocumentFile}. Company-scoped; part of its comment, so
 * `project_task_comment_id` cascades. Nothing is mass-assignable:
 * `ProjectFileStorage` writes every column from the validated upload, never
 * from a request body. Reading one is not audited (ARCHITECTURE.md §9.3) —
 * a task attachment is a working file, not a confidential tender paper.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_task_comment_id
 * @property string $original_name
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectTaskComment $comment
 * @property-read User|null $insertedBy
 */
#[ObservedBy(ActorObserver::class)]
class ProjectTaskCommentFile extends Model
{
    /** @use HasFactory<ProjectTaskCommentFileFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return BelongsTo<ProjectTaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(ProjectTaskComment::class, 'project_task_comment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }

    /**
     * Whether a browser can show it inline — an image or a PDF. A DOCX cannot.
     */
    public function isViewable(): bool
    {
        return str_starts_with($this->mime, 'image/') || $this->mime === 'application/pdf';
    }
}
