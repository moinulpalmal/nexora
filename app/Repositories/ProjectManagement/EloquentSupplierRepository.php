<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\SupplierData;
use App\Models\ProjectManagement\Supplier;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The suppliers table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentSupplierRepository implements SupplierRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Supplier::query()
            ->with([
                'category:id,code,name',
                'country:id,name',
                'certifications:id,supplier_id,certification_id,expiry_date',
                'certifications.certification:id,code',
            ])
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Supplier::query()->count(),
            'trashed' => Supplier::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Supplier::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Supplier::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return Supplier::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function countInCategory(int $id): int
    {
        return Supplier::withoutGlobalScopes()->where('supplier_category_id', $id)->count();
    }

    public function countInCountry(int $countryId): int
    {
        return Supplier::withoutGlobalScopes()->where('country_id', $countryId)->count();
    }

    public function create(int $companyId, SupplierData $data): Supplier
    {
        $supplier = new Supplier($data->attributes());
        $supplier->company_id = $companyId;
        $supplier->save();

        return $supplier;
    }

    public function update(Supplier $supplier, SupplierData $data): void
    {
        $supplier->update($data->attributes());
    }

    public function delete(Supplier $supplier): void
    {
        $supplier->delete();
    }

    public function restore(Supplier $supplier): void
    {
        $supplier->restore();
    }

    public function forceDelete(Supplier $supplier): void
    {
        $supplier->forceDelete();
    }
}
