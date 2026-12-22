<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\TenderTypeData;
use App\Models\ProjectManagement\TenderType;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The tendertypes table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentTenderTypeRepository implements TenderTypeRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return TenderType::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => TenderType::query()->count(),
            'trashed' => TenderType::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return TenderType::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return TenderType::onlyTrashed()->whereKey($ids)->get();
    }

    public function allForOptions(): Collection
    {
        return TenderType::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(TenderTypeData $data): TenderType
    {
        return TenderType::create($data->attributes());
    }

    public function update(TenderType $tenderType, TenderTypeData $data): void
    {
        $tenderType->update($data->attributes());
    }

    public function delete(TenderType $tenderType): void
    {
        $tenderType->delete();
    }

    public function restore(TenderType $tenderType): void
    {
        $tenderType->restore();
    }

    public function forceDelete(TenderType $tenderType): void
    {
        $tenderType->forceDelete();
    }
}
