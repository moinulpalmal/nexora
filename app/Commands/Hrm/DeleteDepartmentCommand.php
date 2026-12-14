<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Soft delete a department: it moves to Deleted and keeps its code and name
 * reserved in its company.
 *
 * Refused while employees are in it ({@see DepartmentDeletionGuard}).
 */
class DeleteDepartmentCommand
{
    public function __construct(
        private readonly DepartmentRepository $departments,
        private readonly DepartmentDeletionGuard $guard,
    ) {}

    public function handle(Department $department): CommandResult
    {
        $blocker = $this->guard->blocker($department);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->departments->delete($department);

        return CommandResult::ok($department);
    }
}
