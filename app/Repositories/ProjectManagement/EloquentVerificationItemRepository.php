<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\VerificationItemData;
use App\Models\ProjectManagement\VerificationItem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The verificationitems table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentVerificationItemRepository implements VerificationItemRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return VerificationItem::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => VerificationItem::query()->count(),
            'trashed' => VerificationItem::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return VerificationItem::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return VerificationItem::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return VerificationItem::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function create(int $companyId, VerificationItemData $data): VerificationItem
    {
        $item = new VerificationItem($data->attributes());
        $item->company_id = $companyId;
        $item->save();

        return $item;
    }

    public function update(VerificationItem $item, VerificationItemData $data): void
    {
        $item->update($data->attributes());
    }

    public function delete(VerificationItem $item): void
    {
        $item->delete();
    }

    public function restore(VerificationItem $item): void
    {
        $item->restore();
    }

    public function forceDelete(VerificationItem $item): void
    {
        $item->forceDelete();
    }
}
