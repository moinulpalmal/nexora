<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderTypeData;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Edit a tenderType.
 */
class UpdateTenderTypeCommand
{
    public function __construct(private readonly TenderTypeRepository $tenderTypes) {}

    public function handle(TenderType $tenderType, TenderTypeData $data): CommandResult
    {
        $this->tenderTypes->update($tenderType, $data);

        return CommandResult::ok($tenderType);
    }
}
