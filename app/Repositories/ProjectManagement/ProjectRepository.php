<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProjectData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every projects table read and write (ARCHITECTURE.md §7). Commands and
 * queries name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: the model's `company` global scope sees to
 * that, so no read here takes a company (§9.10).
 */
interface ProjectRepository
{
    /**
     * One page of one stage's list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Project>
     */
    public function paginateForList(ProjectStage $stage, array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * One project with everything its details page names: the client, the tender
     * type, the manager with their designation, and who wrote the row.
     */
    public function loadDetails(Project $project): Project;

    /**
     * The two tab counts of one stage's list.
     *
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(ProjectStage $stage): array;

    /**
     * The live rows among the given ids, for a bulk write.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Project>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Project>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many projects the company owns, for `Admin\CompanyDeletionGuard` (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $id): int;

    /**
     * How many projects name the client, for `ClientDeletionGuard` (§9.14),
     * counted as {@see self::countInCompany()}.
     */
    public function countForClient(int $clientId): int;

    /**
     * How many projects name the tender type, for `TenderTypeDeletionGuard`.
     */
    public function countForTenderType(int $tenderTypeId): int;

    /**
     * How many projects the employee manages, for the employee's deletion guard.
     */
    public function countManagedBy(int $employeeId): int;

    /**
     * Write a new project into the given company — the actor's selected
     * company, never a value a browser sent (§9.10) — in the initial stage and
     * with the next project number of that company and year.
     */
    public function create(int $companyId, ProjectData $data): Project;

    public function update(Project $project, ProjectData $data): void;

    public function changeStage(Project $project, ProjectStage $stage): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its number reserved.
     */
    public function delete(Project $project): void;

    public function restore(Project $project): void;

    public function forceDelete(Project $project): void;
}
