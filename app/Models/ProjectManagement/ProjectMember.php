<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Concerns\HasStatus;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\ProjectMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One employee on a project's team, under its manager, with a role on that
 * project (owner, 2026-12-23). Company-scoped (ARCHITECTURE.md §9.10).
 *
 * **Deactivated, never deleted** (owner, 2026-12-26, superseding the
 * 2026-12-23 shape): deactivating transfers the member's open tasks and any
 * tender-document responsibility to another active member in the same
 * transaction, so the row always has somewhere to point its completed work.
 * `status` follows §9.3.1; the unique index on `(project_id, employee_id)`
 * counts an inactive row too, so re-adding the same employee is refused and
 * pointed at Activate instead.
 *
 * **Deliberately not `Audited`.** A member is part of its project, so what
 * happened to the team is written on the *project's* history — one
 * `members-changed` entry through `AuditRecorder` — where the project's History
 * button finds it even after the member is deactivated (ARCHITECTURE.md §9.3).
 * `ActorObserver` still stamps who added and who last changed the row.
 *
 * `company_id` and `project_id` are never fillable: the command copies the
 * project's company onto the row, and the project is the route's.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int $employee_id
 * @property string $role
 * @property RecordStatus $status
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 * @property-read Employee $employee
 * @property-read User|null $insertedBy
 * @property-read Collection<int, ProjectTask> $tasks
 */
#[Fillable(['employee_id', 'role', 'status'])]
#[ObservedBy(ActorObserver::class)]
class ProjectMember extends Model
{
    /** @use HasFactory<ProjectMemberFactory> */
    use BelongsToCompany, HasFactory, HasStatus;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => RecordStatus::class];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /**
     * How the project's history names this member: who, their employee ID and
     * their role. Read from the loaded employee, so a caller loads it first.
     */
    public function auditLabel(): string
    {
        $employee = $this->employee;

        return sprintf('%s (%s) — %s', $employee->name, $employee->employee_code, $this->role);
    }

    /**
     * Without the company scope and with deleted employees, as
     * {@see Project::manager()}: the employee is the project's own company's by
     * validation, and a console reader has no selection.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withoutGlobalScope('company')->withTrashed();
    }

    /**
     * The tasks currently assigned to this member (owner, 2026-12-26) — the
     * live link, so a task whose member was deactivated and reassigned no
     * longer appears here even though {@see ProjectTask::$assignee_employee_id}
     * still names the original author.
     *
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }
}
