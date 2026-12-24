<?php

namespace App\Repositories\Hrm;

use App\Models\Hrm\Employee;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The employees table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps the actor (§9.3).
 */
class EloquentEmployeeRepository implements EmployeeRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Employee::query()
            ->with(['department:id,code,name', 'designation:id,code,name', 'user:id,username,status,deleted_at'])
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Employee::query()->count(),
            'trashed' => Employee::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Employee::query()->with('user')->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Employee::onlyTrashed()->with('user')->whereKey($ids)->get();
    }

    public function create(int $companyId, array $attributes): Employee
    {
        $employee = new Employee($attributes);
        $employee->company_id = $companyId;
        $employee->save();

        return $employee;
    }

    public function update(Employee $employee, array $attributes): void
    {
        $employee->update($attributes);
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    public function restore(Employee $employee): void
    {
        $employee->restore();
    }

    public function forceDelete(Employee $employee): void
    {
        $employee->forceDelete();
    }

    public function linkUser(Employee $employee, User $user): void
    {
        $employee->forceFill(['user_id' => $user->id])->save();
        $employee->setRelation('user', $user);
    }

    public function countInDepartment(int $departmentId): int
    {
        return Employee::withoutGlobalScopes()->where('department_id', $departmentId)->count();
    }

    public function countWithDesignation(int $designationId): int
    {
        return Employee::withoutGlobalScopes()->where('designation_id', $designationId)->count();
    }

    public function countInCompany(int $companyId): int
    {
        return Employee::withoutGlobalScopes()->where('company_id', $companyId)->count();
    }

    public function allForManagerOptions(): Collection
    {
        return Employee::query()->orderBy('name')->get(['id', 'employee_code', 'name', 'status']);
    }

    public function activeForMemberOptions(): Collection
    {
        return Employee::query()->active()->with('designation:id,name')->orderBy('name')->get(['id', 'employee_code', 'name', 'designation_id']);
    }
}
