<?php

namespace App\Repositories\Hrm;

use App\Models\Hrm\Employee;

/**
 * The employees table over Eloquent.
 */
class EloquentEmployeeRepository implements EmployeeRepository
{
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
}
