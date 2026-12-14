<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\CertificationCategoryResource;
use App\Models\ProjectManagement\CertificationCategory;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The certificationcategories list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class CertificationCategoryListQuery
{
    public function __construct(
        private readonly CertificationCategoryRepository $certificationCategories,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->certificationCategories
            ->paginateForList($filters, $trashed)
            ->through(fn (CertificationCategory $category): array => CertificationCategoryResource::make($category)->toArray($this->request));
    }
}
