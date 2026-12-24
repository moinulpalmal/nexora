<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Department;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Soft delete the ticked departments (Active tab).
 *
 * The repository's read is the selected company's, so an id belonging to
 * another company's department is not found, not written and not counted
 * (ARCHITECTURE.md §9.10).
 */
class BulkDeleteDepartmentsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly DepartmentRepository $departments,
        private readonly DeleteDepartmentCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->departments->activeByIds($ids),
            fn (Department $department): CommandResult => $this->delete->handle($department),
            fn (Department $department): string => $department->code,
        );
    }
}
