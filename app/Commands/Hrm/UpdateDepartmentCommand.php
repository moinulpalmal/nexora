<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\DepartmentData;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Edit a department. Its company never changes: moving a department between
 * companies is not a thing the ERP does (ARCHITECTURE.md §9.10).
 */
class UpdateDepartmentCommand
{
    public function __construct(private readonly DepartmentRepository $departments) {}

    public function handle(Department $department, DepartmentData $data): CommandResult
    {
        $this->departments->update($department, $data);

        return CommandResult::ok($department);
    }
}
