<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\UnitData;
use App\Models\ProjectManagement\Unit;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The units table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentUnitRepository implements UnitRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Unit::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Unit::query()->count(),
            'trashed' => Unit::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Unit::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Unit::onlyTrashed()->whereKey($ids)->get();
    }

    public function create(UnitData $data): Unit
    {
        return Unit::create($data->attributes());
    }

    public function update(Unit $unit, UnitData $data): void
    {
        $unit->update($data->attributes());
    }

    public function delete(Unit $unit): void
    {
        $unit->delete();
    }

    public function restore(Unit $unit): void
    {
        $unit->restore();
    }

    public function forceDelete(Unit $unit): void
    {
        $unit->forceDelete();
    }

    public function allForOptions(): Collection
    {
        return Unit::query()->orderBy('name')->get(['id', 'code', 'name', 'symbol', 'decimal_places', 'status']);
    }
}
