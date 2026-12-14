<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Permanently delete the ticked departments (Deleted tab), each recorded by
 * {@see ForceDeleteDepartmentCommand}.
 */
class BulkForceDeleteDepartmentsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly DepartmentRepository $departments,
        private readonly ForceDeleteDepartmentCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->departments->trashedByIds($ids),
            fn (Department $department): CommandResult => $this->forceDelete->handle($department),
            fn (Department $department): string => $department->code,
        );
    }
}
