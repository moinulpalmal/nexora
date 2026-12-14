<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteDesignationCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteDesignationsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly DesignationRepository $designations,
        private readonly DeleteDesignationCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->designations->activeByIds($ids),
            fn (Designation $designation): CommandResult => $this->delete->handle($designation),
            fn (Designation $designation): string => $designation->code,
        );
    }
}
