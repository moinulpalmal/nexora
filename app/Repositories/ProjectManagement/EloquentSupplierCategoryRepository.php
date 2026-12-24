<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\SupplierCategoryData;
use App\Models\ProjectManagement\SupplierCategory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The suppliercategories table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentSupplierCategoryRepository implements SupplierCategoryRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return SupplierCategory::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => SupplierCategory::query()->count(),
            'trashed' => SupplierCategory::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return SupplierCategory::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return SupplierCategory::onlyTrashed()->whereKey($ids)->get();
    }

    public function allForOptions(): Collection
    {
        return SupplierCategory::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(SupplierCategoryData $data): SupplierCategory
    {
        return SupplierCategory::create($data->attributes());
    }

    public function update(SupplierCategory $category, SupplierCategoryData $data): void
    {
        $category->update($data->attributes());
    }

    public function delete(SupplierCategory $category): void
    {
        $category->delete();
    }

    public function restore(SupplierCategory $category): void
    {
        $category->restore();
    }

    public function forceDelete(SupplierCategory $category): void
    {
        $category->forceDelete();
    }
}
