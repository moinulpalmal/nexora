<?php

namespace App\Repositories\Hrm;

use App\Commands\Hrm\DeleteDepartmentCommand;
use App\Commands\Hrm\DeleteDesignationCommand;
use App\Data\Hrm\EmployeeData;
use App\Models\Hrm\Employee;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every employees table read and write (ARCHITECTURE.md §7).
 *
 * The `countIn*` / `countWith*` methods answer other modules' deletion guards
 * (§9.14): they count with every global scope removed and deleted employees
 * included, because whether a row is in use is a question about the database,
 * not about what the actor can see, and a deleted employee still points at its
 * department and designation.
 *
 * The write methods take an attribute array rather than a DTO, because an
 * employee is written from two places with different columns: the form sends a
 * whole record (minus the salary, when the actor may not see it) and the sheet
 * importer a partial row. {@see EmployeeData} shapes the form's.
 */
interface EmployeeRepository
{
    /**
     * One page of the list, with each employee's department, designation and
     * linked account.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Employee>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * The ticked rows of the Active tab, with their accounts — the bulk
     * commands guard each one, and the guard asks about the account.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Employee>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Employee>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(int $companyId, array $attributes): Employee;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Employee $employee, array $attributes): void;

    public function delete(Employee $employee): void;

    public function restore(Employee $employee): void;

    public function forceDelete(Employee $employee): void;

    /**
     * Point the employee at the account just opened for them. Written quietly:
     * the link is bookkeeping, and the account's own creation is already
     * recorded.
     */
    public function linkUser(Employee $employee, User $user): void;

    /**
     * How many employees are in the department, for
     * {@see DeleteDepartmentCommand}.
     */
    public function countInDepartment(int $departmentId): int;

    /**
     * How many employees hold the designation, for
     * {@see DeleteDesignationCommand}.
     */
    public function countWithDesignation(int $designationId): int;

    /**
     * How many employees belong to the company, for
     * `Admin\DeleteCompanyCommand`.
     */
    public function countInCompany(int $companyId): int;

    /**
     * Every employee of the selected company a project's manager may be picked
     * from, inactive ones included and ordered by name — the form offers the
     * active ones plus the row already chosen. Shaped by `ManagerOptionsQuery`.
     *
     * @return Collection<int, Employee>
     */
    public function allForManagerOptions(): Collection;

    /**
     * The active employees of the selected company a project's team may be
     * added from, with their designation (the role a row starts with) and
     * ordered by name. `ProjectMemberOptionsQuery` leaves out the people
     * already on the project.
     *
     * @return Collection<int, Employee>
     */
    public function activeForMemberOptions(): Collection;
}
