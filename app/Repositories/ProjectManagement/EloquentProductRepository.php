<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProductData;
use App\Models\ProjectManagement\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The products table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentProductRepository implements ProductRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Product::query()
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
            'active' => Product::query()->count(),
            'trashed' => Product::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Product::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Product::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return Product::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function countInCategory(int $id): int
    {
        return Product::withoutGlobalScopes()->where('product_category_id', $id)->count();
    }

    public function create(int $companyId, ProductData $data): Product
    {
        $product = new Product($data->attributes());
        $product->company_id = $companyId;
        $product->save();

        return $product;
    }

    public function update(Product $product, ProductData $data): void
    {
        $product->update($data->attributes());
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function restore(Product $product): void
    {
        $product->restore();
    }

    public function forceDelete(Product $product): void
    {
        $product->forceDelete();
    }

    public function searchInCategory(int $categoryId, string $query, int $limit = 50): Collection
    {
        $term = trim($query);

        return Product::query()
            ->active()
            ->where('product_category_id', $categoryId)
            ->when($term !== '', function (Builder $builder) use ($term): void {
                $pattern = '%'.Product::escapeLike($term).'%';

                $builder->where(function (Builder $match) use ($pattern): void {
                    Product::whereLikeLiteral($match, 'name', $pattern);
                    $match->orWhere(function (Builder $orCode) use ($pattern): void {
                        Product::whereLikeLiteral($orCode, 'code', $pattern);
                    });
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'code', 'name']);
    }

    public function allForOptions(): Collection
    {
        return Product::query()->with('category:id,name')->orderBy('name')->get(['id', 'product_category_id', 'code', 'name', 'status']);
    }
}
