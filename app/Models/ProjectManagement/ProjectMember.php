<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\ProjectMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One employee on a project's team, under its manager, with a role on that
 * project (owner, 2026-12-23). Company-scoped (ARCHITECTURE.md §9.10).
 *
 * **Deliberately not `Audited`.** A member is part of its project, so what
 * happened to the team is written on the *project's* history — one
 * `members-changed` entry through `AuditRecorder` — where the project's History
 * button finds it even after the member row is gone (ARCHITECTURE.md §9.3).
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
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 * @property-read Employee $employee
 * @property-read User|null $insertedBy
 */
#[Fillable(['employee_id', 'role'])]
#[ObservedBy(ActorObserver::class)]
class ProjectMember extends Model
{
    /** @use HasFactory<ProjectMemberFactory> */
    use BelongsToCompany, HasFactory;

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
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }
}
