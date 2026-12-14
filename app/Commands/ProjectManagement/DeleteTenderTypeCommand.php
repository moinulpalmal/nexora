<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Soft delete a tenderType: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteTenderTypeCommand
{
    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
    ) {}

    public function handle(TenderType $tenderType): CommandResult
    {
        $this->tenderTypes->delete($tenderType);

        return CommandResult::ok($tenderType);
    }
}
