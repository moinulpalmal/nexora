<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\ClientResource;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The clients list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class ClientListQuery
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->clients
            ->paginateForList($filters, $trashed)
            ->through(fn (Client $client): array => ClientResource::make($client)->toArray($this->request));
    }
}
