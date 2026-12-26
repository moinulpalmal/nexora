<?php

declare(strict_types=1);

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Models\User;
use App\Observers\ActorObserver;
use Database\Factories\ProjectManagement\ProjectTaskCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One entry in a task's thread (owner, 2026-12-26): an ordinary comment, the
 * assignee's report, the manager's reason for returning it, or the manager's
 * reason for pushing the deadline later ({@see ProjectTaskCommentKind}).
 * Company-scoped; part of its task, so `project_task_id` cascades and carries
 * no soft delete of its own — deleting the thread goes with the task.
 *
 * **Deliberately not `Audited`** (ARCHITECTURE.md §9.3): the thread is the
 * record for ordinary conversation, and `report`/`returned`/`extension`
 * entries are permanent, so nothing here needs an audit trail of its own.
 * **Deleting a `comment` entry is the one exception** — recorded on the
 * *project's* history by the command that deletes it, because erasing part
 * of an otherwise-unaudited record is the one act that has to be traceable.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_task_id
 * @property ProjectTaskCommentKind $kind
 * @property string|null $body
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectTask $task
 * @property-read Collection<int, ProjectTaskCommentFile> $files
 * @property-read User|null $insertedBy
 */
#[Fillable(['body'])]
#[ObservedBy(ActorObserver::class)]
class ProjectTaskComment extends Model
{
    /** @use HasFactory<ProjectTaskCommentFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => ProjectTaskCommentKind::class];
    }

    /**
     * @return BelongsTo<ProjectTask, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    /**
     * @return HasMany<ProjectTaskCommentFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProjectTaskCommentFile::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }
}
