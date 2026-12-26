<?php

declare(strict_types=1);

namespace App\Models\ProjectManagement;

use App\Commands\ProjectManagement\ProjectTaskGateGuard;
use App\Concerns\BelongsToCompany;
use App\Concerns\Listable;
use App\Enums\FilterType;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Observers\ActorObserver;
use Database\Factories\ProjectManagement\ProjectTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One piece of work a project manager assigns to a member of its team, with a
 * deadline (owner, 2026-12-26). Company-scoped and restorable
 * (ARCHITECTURE.md §9.10).
 *
 * **Deliberately not `Audited`**, like {@see ProjectMember} and
 * {@see TenderDocument}: the task is part of its project, so its lifecycle is
 * written on the *project's* history through `AuditRecorder` (§9.3) — created,
 * reassigned, extended, submitted, reviewed, deleted, restored, permanently
 * deleted, files uploaded or removed. Its comment thread is the unaudited
 * record of ordinary conversation; only deleting a comment is audited.
 *
 * `project_member_id` is the **live** assignment: nullable, `nullOnDelete`.
 * `assignee_employee_id` is the **durable** record of who did the work —
 * copied from the member at write time, never null, `restrictOnDelete` — so a
 * completed task still names its author once the member has left the team.
 * `stage` is stamped from the project's stage when the task is created and
 * never edited: {@see ProjectTaskGateGuard}
 * counts open tasks by it against {@see ProjectStage::rank()}.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int|null $project_member_id
 * @property int $assignee_employee_id
 * @property string $name
 * @property string|null $description
 * @property string|null $remarks
 * @property Carbon $deadline
 * @property ProjectStage $stage
 * @property ProjectTaskStatus $status
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read bool $overdue
 * @property-read Project $project
 * @property-read ProjectMember|null $member
 * @property-read Employee $assignee
 * @property-read Collection<int, ProjectTaskComment> $comments
 * @property-read User|null $insertedBy
 * @property-read User|null $lastUpdatedBy
 */
#[Fillable(['name', 'description', 'remarks', 'deadline'])]
#[ObservedBy(ActorObserver::class)]
class ProjectTask extends Model
{
    /** @use HasFactory<ProjectTaskFactory> */
    use BelongsToCompany, HasFactory, Listable, SoftDeletes;

    /**
     * @var array<literal-string, FilterType>
     */
    public const array FILTERABLE = [
        'name' => FilterType::Contains,
        'status' => FilterType::Equals,
        'stage' => FilterType::Equals,
    ];

    /**
     * @var list<string>
     */
    public const array SORTABLE = ['name', 'deadline', 'created_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'stage' => ProjectStage::class,
            'status' => ProjectTaskStatus::class,
        ];
    }

    /**
     * Whether the task's deadline has passed and it is still not complete —
     * derived, never stored, as {@see TenderDocument::state()}.
     *
     * @return Attribute<bool, never>
     */
    protected function overdue(): Attribute
    {
        return Attribute::get(fn (): bool => $this->status->isOpen() && $this->deadline->lt(today()));
    }

    /**
     * Only the tasks whose stage ranks strictly below the given one and that
     * are still open — what a forward stage change is refused for
     * ({@see ProjectTaskGateGuard}).
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function openBelowRank(Builder $query, int $rank): void
    {
        $ranked = array_values(array_filter(
            ProjectStage::cases(),
            fn (ProjectStage $stage): bool => $stage->rank() !== null && $stage->rank() < $rank,
        ));

        $query->whereIn('stage', array_map(fn (ProjectStage $stage): string => $stage->value, $ranked))
            ->where('status', '!=', ProjectTaskStatus::Completed->value);
    }

    /**
     * A deleted project still names its tasks until they are moved off.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * The live assignment. `null` once the member who held it is deactivated
     * and nobody has replaced them yet (the deactivation guard refuses that).
     *
     * @return BelongsTo<ProjectMember, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(ProjectMember::class, 'project_member_id');
    }

    /**
     * The durable record of who did the work, without the company scope and
     * with deleted employees, as {@see ProjectMember::employee()}.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assignee_employee_id')->withoutGlobalScope('company')->withTrashed();
    }

    /**
     * The thread, oldest first.
     *
     * @return HasMany<ProjectTaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ProjectTaskComment::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by')->withTrashed();
    }

    /**
     * How the project's history names this task.
     */
    public function auditLabel(): string
    {
        return sprintf('%s (due %s)', $this->name, $this->deadline->format('Y-m-d'));
    }
}
