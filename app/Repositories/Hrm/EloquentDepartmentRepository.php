<?php

namespace App\Repositories\Hrm;

use App\Data\Hrm\DepartmentData;
use App\Models\Hrm\Department;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The departments table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3);
 * a repository that reached for the query builder would silently skip both.
 */
class EloquentDepartmentRepository implements DepartmentRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Department::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Department::query()->count(),
            'trashed' => Department::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Department::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Department::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $companyId): int
    {
        return Department::withoutGlobalScopes()->where('company_id', $companyId)->count();
    }

    public function allForOptions(): Collection
    {
        return Department::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(int $companyId, DepartmentData $data): Department
    {
        $department = new Department($data->attributes());
        $department->company_id = $companyId;
        $department->save();

        return $department;
    }

    public function update(Department $department, DepartmentData $data): void
    {
        $department->update($data->attributes());
    }

    public function delete(Department $department): void
    {
        $department->delete();
    }

    public function restore(Department $department): void
    {
        $department->restore();
    }

    public function forceDelete(Department $department): void
    {
        $department->forceDelete();
    }
}
