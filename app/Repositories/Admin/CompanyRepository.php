<?php

namespace App\Repositories\Admin;

use App\Data\Admin\CompanyData;
use App\Models\Admin\Company;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every companies table read and write (ARCHITECTURE.md §7).
 *
 * The Company master is Admin's and is not itself company-scoped (§9.10): it is
 * the table every other company-scoped row points at.
 */
interface CompanyRepository
{
    /**
     * One page of the list, with each company's user count.
     *
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, Company>
     */
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator;

    /**
     * @return array{active: int, trashed: int}
     */
    public function tabCounts(): array;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Company>
     */
    public function activeByIds(array $ids): Collection;

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Company>
     */
    public function trashedByIds(array $ids): Collection;

    public function create(CompanyData $data): Company;

    public function update(Company $company, CompanyData $data): void;

    /**
     * Soft delete: the company keeps its name and short code reserved.
     */
    public function delete(Company $company): void;

    public function restore(Company $company): void;

    public function forceDelete(Company $company): void;
}
