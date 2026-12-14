<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteTenderTypeCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteTenderTypesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
        private readonly DeleteTenderTypeCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->tenderTypes->activeByIds($ids),
            fn (TenderType $tenderType): CommandResult => $this->delete->handle($tenderType),
            fn (TenderType $tenderType): string => $tenderType->code,
        );
    }
}
