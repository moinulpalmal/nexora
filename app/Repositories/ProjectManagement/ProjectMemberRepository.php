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
     * The ids of the employees already on the project's team.
     *
     * @return list<int>
     */
    public function employeeIdsIn(Project $project): array;

    /**
     * Add each employee to the project's team, in the project's company.
     * Written one row at a time so the actor stamps fire.
     *
     * @param  list<ProjectMemberData>  $members
     * @return list<ProjectMember> with their employee and designation loaded
     */
    public function addMany(Project $project, array $members): array;

    public function updateRole(ProjectMember $member, string $role): void;

    public function delete(ProjectMember $member): void;

    /**
     * How many teams the employee is on, for `Hrm\EmployeeDeletionGuard`
     * (§9.14) — counted with every global scope removed and deleted projects
     * included, because whether a row is in use is a question about the
     * database, not about what the actor can see.
     */
    public function countForEmployee(int $employeeId): int;
}
