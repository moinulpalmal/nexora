<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderTypeData;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Create a tenderType. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateTenderTypeCommand
{
    public function __construct(private readonly TenderTypeRepository $tenderTypes) {}

    public function handle(TenderTypeData $data): CommandResult
    {
        return CommandResult::ok($this->tenderTypes->create($data));
    }
}
