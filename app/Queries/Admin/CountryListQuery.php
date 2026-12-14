<?php

namespace App\Queries\Admin;

use App\Http\Resources\Admin\CountryResource;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The countries list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class CountryListQuery
{
    public function __construct(
        private readonly CountryRepository $countries,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->countries
            ->paginateForList($filters, $trashed)
            ->through(fn (Country $country): array => CountryResource::make($country)->toArray($this->request));
    }
}
