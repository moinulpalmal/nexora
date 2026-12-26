<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\CertificationData;
use App\Models\ProjectManagement\Certification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The certifications table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentCertificationRepository implements CertificationRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Certification::query()
            ->with('category:id,code,name')
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Certification::query()->count(),
            'trashed' => Certification::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Certification::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Certification::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCategory(int $id): int
    {
        return Certification::withoutGlobalScopes()->where('certification_category_id', $id)->count();
    }

    public function create(CertificationData $data): Certification
    {
        return Certification::create($data->attributes());
    }

    public function update(Certification $certification, CertificationData $data): void
    {
        $certification->update($data->attributes());
    }

    public function delete(Certification $certification): void
    {
        $certification->delete();
    }

    public function restore(Certification $certification): void
    {
        $certification->restore();
    }

    public function forceDelete(Certification $certification): void
    {
        $certification->forceDelete();
    }

    public function allForOptions(): Collection
    {
        return Certification::query()->orderBy('name')->get(['id', 'certification_category_id', 'code', 'name', 'status']);
    }
}
