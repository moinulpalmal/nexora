<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\CertificationCategoryData;
use App\Models\ProjectManagement\CertificationCategory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The certificationcategories table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentCertificationCategoryRepository implements CertificationCategoryRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return CertificationCategory::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => CertificationCategory::query()->count(),
            'trashed' => CertificationCategory::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return CertificationCategory::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return CertificationCategory::onlyTrashed()->whereKey($ids)->get();
    }

    public function allForOptions(): Collection
    {
        return CertificationCategory::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(CertificationCategoryData $data): CertificationCategory
    {
        return CertificationCategory::create($data->attributes());
    }

    public function update(CertificationCategory $category, CertificationCategoryData $data): void
    {
        $category->update($data->attributes());
    }

    public function delete(CertificationCategory $category): void
    {
        $category->delete();
    }

    public function restore(CertificationCategory $category): void
    {
        $category->restore();
    }

    public function forceDelete(CertificationCategory $category): void
    {
        $category->forceDelete();
    }
}
