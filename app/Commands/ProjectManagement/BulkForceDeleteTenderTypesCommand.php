<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteTenderTypeCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteTenderTypesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
        private readonly ForceDeleteTenderTypeCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->tenderTypes->trashedByIds($ids),
            fn (TenderType $tenderType): CommandResult => $this->forceDelete->handle($tenderType),
            fn (TenderType $tenderType): string => $tenderType->code,
        );
    }
}
