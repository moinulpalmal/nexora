<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\VerificationItemResource;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The verificationitems list: one page of rows for the open tab (ARCHITECTURE.md §7,
 * §8.6).
 *
 * Rows are mapped **through the paginator**, which keeps Laravel's flat
 * paginator JSON — `data`, `current_page`, `last_page`, `links` — the shape
 * `resources/js/types/ui.ts` and the shared pagination component expect.
 */
class VerificationItemListQuery
{
    public function __construct(
        private readonly VerificationItemRepository $verificationItems,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->verificationItems
            ->paginateForList($filters, $trashed)
            ->through(fn (VerificationItem $item): array => VerificationItemResource::make($item)->toArray($this->request));
    }
}
