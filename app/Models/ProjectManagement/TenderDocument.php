<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\TenderDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One paper a project's tender needs (owner, 2026-12-23): a name, what it is, an
 * upload deadline and — optionally — the team member responsible for collecting
 * and uploading it. Company-scoped (ARCHITECTURE.md §9.10).
 *
 * **Deliberately not `Audited`**, like {@see ProjectMember}: the document is part
 * of its project, so its story is written on the *project's* history through
 * `AuditRecorder` (§9.3). `ActorObserver` still stamps who added and who last
 * changed the row.
 *
 * `company_id` and `project_id` are never fillable: the repository copies the
 * project's company onto the row, and the project is the route's.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property string $name
 * @property string|null $description
 * @property string|null $remarks
 * @property Carbon $upload_deadline
 * @property int|null $project_member_id
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 * @property-read ProjectMember|null $member
 * @property-read Collection<int, TenderDocumentFile> $files
 */
#[Fillable(['name', 'description', 'remarks', 'upload_deadline', 'project_member_id'])]
#[ObservedBy(ActorObserver::class)]
class TenderDocument extends Model
{
    /** @use HasFactory<TenderDocumentFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['upload_deadline' => 'date'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * The responsible team member, if one is named.
     *
     * @return BelongsTo<ProjectMember, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'project_member_id');
    }

    /**
     * @return HasMany<TenderDocumentFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(TenderDocumentFile::class)->orderBy('id');
    }

    /**
     * Where the document stands, derived and never stored (owner, 2026-12-23):
     * `uploaded` once it has a file, else `overdue` when its deadline has passed,
     * else `pending`. Reads the loaded files, so a caller loads them first.
     */
    public function state(): string
    {
        return match (true) {
            $this->files->isNotEmpty() => 'uploaded',
            $this->upload_deadline->lt(today()) => 'overdue',
            default => 'pending',
        };
    }

    /**
     * How the project's history names this document.
     */
    public function auditLabel(): string
    {
        return sprintf('%s (due %s)', $this->name, $this->upload_deadline->format('Y-m-d'));
    }
}
