<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ClientData;
use App\Models\ProjectManagement\Client;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every clients table read and write (ARCHITECTURE.md §7). Commands and queries
 * name this interface, so a unit test hands them a double instead of a
 * database.
 *
 * Reads are the selected company's: the model's `company` global scope sees to
 * that, so no method here takes a company (§9.10).
 */
interface ClientRepository
{
    /**
     * One page of the list, filtered and sorted by the request's state.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Client>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * The two tab counts.
     *
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * The live rows among the given ids, for a bulk write.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Client>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * The soft-deleted rows among the given ids.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Client>
     */
    public function trashedByIds(array $ids): Collection;

    /**
     * How many clients the row owns, for `Admin\DeleteCompanyCommand`'s guard (§9.14).
     *
     * Counted with every global scope removed and deleted rows included:
     * whether a row is in use is a question about the database, not about what
     * the actor can see.
     */
    public function countInCompany(int $id): int;

    /**
     * Every client of the selected company a picker may offer, inactive ones
     * included and ordered by name — the form offers the active ones plus the
     * row already chosen, the list filter all of them. Shaped by
     * `ClientOptionsQuery`.
     *
     * @return Collection<int, Client>
     */
    public function allForOptions(): Collection;

    /**
     * Write a new client into the given company — the actor's selected
     * company from the form, never a value a browser sent (§9.10).
     */
    public function create(int $companyId, ClientData $data): Client;

    public function update(Client $client, ClientData $data): void;

    /**
     * Soft delete: the row moves to Deleted and keeps its values reserved.
     */
    public function delete(Client $client): void;

    public function restore(Client $client): void;

    public function forceDelete(Client $client): void;
}
