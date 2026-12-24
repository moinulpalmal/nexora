<?php

namespace App\Repositories\Hrm;

use App\Data\Hrm\DepartmentData;
use App\Models\Hrm\Department;
use App\Queries\Hrm\DepartmentOptionsQuery;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every departments table read and write (ARCHITECTURE.md §7). Commands and
 * queries name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: `Department`'s `company` global scope sees
 * to that, so no method here takes a company (§9.10). The one exception is
 * {@see self::create()}, which is told the company explicitly because nothing
 * is being read.
 */
interface DepartmentRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Department>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * The two tab counts of the selected company.
     *
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * The live departments among the given ids, for a bulk write. An id of
     * another company's department is not found, so it is never written and
     * never counted (§9.10).
     *
     * @param  list<int>  $ids
     * @return Collection<int, Department>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted departments among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Department>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many departments belong to the company, for
     * `Admin\DeleteCompanyCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $companyId): int;

    /**
     * Every departments row a picker may offer, inactive ones included and ordered
     * by name — the form offers the active ones plus the row already chosen,
     * the list filter all of them. Shaped by {@see DepartmentOptionsQuery}.
     *
     * @return Collection<int, Department>
     */
    public function allForOptions(): Collection;

    /**
     * Write a new department into the given company — the actor's selected
     * company from the form, the staged import's company from a sheet.
     */
    public function create(int $companyId, DepartmentData $data): Department;

    public function update(Department $department, DepartmentData $data): void;

    /**
     * Soft delete: the department moves to Deleted and keeps its code and name
     * reserved in its company.
     */
    public function delete(Department $department): void;

    public function restore(Department $department): void;

    public function forceDelete(Department $department): void;
}
