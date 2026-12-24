<?php

namespace App\Repositories\Hrm;

use App\Data\Hrm\DesignationData;
use App\Models\Hrm\Designation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The designations table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentDesignationRepository implements DesignationRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Designation::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Designation::query()->count(),
            'trashed' => Designation::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Designation::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Designation::onlyTrashed()->whereKey($ids)->get();
    }

    public function allForOptions(): Collection
    {
        return Designation::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(DesignationData $data): Designation
    {
        return Designation::create($data->attributes());
    }

    public function update(Designation $designation, DesignationData $data): void
    {
        $designation->update($data->attributes());
    }

    public function delete(Designation $designation): void
    {
        $designation->delete();
    }

    public function restore(Designation $designation): void
    {
        $designation->restore();
    }

    public function forceDelete(Designation $designation): void
    {
        $designation->forceDelete();
    }
}
