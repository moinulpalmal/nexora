<?php

namespace App\Repositories\Hrm;

use App\Commands\Hrm\DeleteDepartmentCommand;
use App\Commands\Hrm\DeleteDesignationCommand;

/**
 * Every employees table read and write (ARCHITECTURE.md §7).
 *
 * The `countIn*` / `countWith*` methods answer other modules' deletion guards
 * (§9.14): they count with every global scope removed and deleted employees
 * included, because whether a row is in use is a question about the database,
 * not about what the actor can see, and a deleted employee still points at its
 * department and designation.
 */
interface EmployeeRepository
{
    /**
     * How many employees are in the department, for
     * {@see DeleteDepartmentCommand}.
     */
    public function countInDepartment(int $departmentId): int;

    /**
     * How many employees hold the designation, for
     * {@see DeleteDesignationCommand}.
     */
    public function countWithDesignation(int $designationId): int;

    /**
     * How many employees belong to the company, for
     * `Admin\DeleteCompanyCommand`.
     */
    public function countInCompany(int $companyId): int;
}
