<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Bring a soft-deleted department back to Active. Nothing guards it: its code
 * and name stayed reserved while it was away, so there is nothing to clash
 * with.
 */
class RestoreDepartmentCommand
{
    public function __construct(private readonly DepartmentRepository $departments) {}

    public function handle(Department $department): CommandResult
    {
        $this->departments->restore($department);

        return CommandResult::ok($department);
    }
}
