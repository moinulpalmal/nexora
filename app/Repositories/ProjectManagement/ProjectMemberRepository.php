<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProjectMemberData;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Support\Collection;

/**
 * Every project_members table read and write (ARCHITECTURE.md §7). Commands and
 * queries name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's through the model's `company` scope, except
 * {@see self::countForEmployee()}, which answers a deletion guard (§9.14).
 */
interface ProjectMemberRepository
{
    /**
     * A project's team in the order they joined, each with the employee, their
     * designation and the one who added them.
     *
     * @return Collection<int, ProjectMember>
     */
    public function forProject(Project $project): Collection;

    /**
     * The ids of every employee ever added to the project's team, active or
     * deactivated (owner, 2026-12-26) — a deactivated member's row is never
     * deleted, so re-adding the same employee is refused, not duplicated.
     *
     * @return list<int>
     */
    public function employeeIdsIn(Project $project): array;

    /**
     * The ids of the employees **actively** on the project's team — what the
     * manager comparison and every team-lock guard hold an actor to (owner,
     * 2026-12-26): a deactivated member no longer counts as "on the team".
     *
     * @return list<int>
     */
    public function activeEmployeeIdsIn(Project $project): array;

    /**
     * Add each employee to the project's team, in the project's company.
     * Written one row at a time so the actor stamps fire.
     *
     * @param  list<ProjectMemberData>  $members
     * @return list<ProjectMember> with their employee and designation loaded
     */
    public function addMany(Project $project, array $members): array;

    public function updateRole(ProjectMember $member, string $role): void;

    /**
     * The project's other **active** members, for the deactivation dialog's
     * successor picker (owner, 2026-12-26) — the member being deactivated is
     * never offered to take their own work.
     *
     * @return Collection<int, ProjectMember>
     */
    public function otherActiveMembers(Project $project, int $excludeMemberId): Collection;

    public function deactivate(ProjectMember $member): void;

    public function activate(ProjectMember $member): void;

    /**
     * How many teams the employee is **actively** on, for
     * `Hrm\EmployeeDeletionGuard` (§9.14) — counted with every global scope
     * removed and deleted projects included, because whether a row is in use
     * is a question about the database, not about what the actor can see.
     * A deactivated membership does not count (owner, 2026-12-26): a task
     * naming the employee has its own `restrictOnDelete`, directly on
     * `employees`, so this guard is free to clear once every team they were
     * on has let them go.
     */
    public function countForEmployee(int $employeeId): int;
}
