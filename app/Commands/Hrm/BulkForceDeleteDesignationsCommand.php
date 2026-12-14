<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteDesignationCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteDesignationsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly DesignationRepository $designations,
        private readonly ForceDeleteDesignationCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->designations->trashedByIds($ids),
            fn (Designation $designation): CommandResult => $this->forceDelete->handle($designation),
            fn (Designation $designation): string => $designation->code,
        );
    }
}
