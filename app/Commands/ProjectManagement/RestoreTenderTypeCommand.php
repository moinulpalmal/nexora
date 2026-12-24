<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Bring a soft-deleted tenderType back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreTenderTypeCommand
{
    public function __construct(private readonly TenderTypeRepository $tenderTypes) {}

    public function handle(TenderType $tenderType): CommandResult
    {
        $this->tenderTypes->restore($tenderType);

        return CommandResult::ok($tenderType);
    }
}
