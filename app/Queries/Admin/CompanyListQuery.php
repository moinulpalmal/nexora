<?php

namespace App\Queries\Admin;

use App\Commands\Admin\CompanyDeletionGuard;
use App\Http\Resources\Admin\CompanyResource;
use App\Models\Admin\Company;
use App\Repositories\Admin\CompanyRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The companies list (ARCHITECTURE.md §7, §8.6).
 *
 * Each row carries its `deletion_blocker` so the page can explain, before
 * anyone clicks, why a company cannot go — the same sentence the command would
 * refuse with. It is the guard's answer, not a column, so the query asks the
 * guard and adds it to the resource's row.
 */
class CompanyListQuery
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly CompanyDeletionGuard $guard,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, non-empty-array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->companies
            ->paginateForList($filters, $trashed)
            ->through(fn (Company $company): array => [
                ...CompanyResource::make($company)->toArray($this->request),
                'deletion_blocker' => $this->guard->blocker($company),
            ]);
    }
}
