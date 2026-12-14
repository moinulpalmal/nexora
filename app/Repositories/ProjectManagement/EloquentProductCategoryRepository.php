<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProductCategoryData;
use App\Models\ProjectManagement\ProductCategory;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The productcategories table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentProductCategoryRepository implements ProductCategoryRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return ProductCategory::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => ProductCategory::query()->count(),
            'trashed' => ProductCategory::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return ProductCategory::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return ProductCategory::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return ProductCategory::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function allForOptions(): Collection
    {
        return ProductCategory::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function takenNamesIn(int $companyId): array
    {
        $taken = ProductCategory::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['code', 'name']);

        return [
            'codes' => array_fill_keys($taken->map(fn (ProductCategory $category): string => mb_strtoupper($category->code))->all(), true),
            'names' => array_fill_keys($taken->map(fn (ProductCategory $category): string => mb_strtolower($category->name))->all(), true),
        ];
    }

    public function create(int $companyId, ProductCategoryData $data): ProductCategory
    {
        $category = new ProductCategory($data->attributes());
        $category->company_id = $companyId;
        $category->save();

        return $category;
    }

    public function update(ProductCategory $category, ProductCategoryData $data): void
    {
        $category->update($data->attributes());
    }

    public function delete(ProductCategory $category): void
    {
        $category->delete();
    }

    public function restore(ProductCategory $category): void
    {
        $category->restore();
    }

    public function forceDelete(ProductCategory $category): void
    {
        $category->forceDelete();
    }
}
