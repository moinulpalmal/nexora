<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\TenderTypeRepository;

/**
 * Soft delete a tenderType: it moves to Deleted and keeps its values reserved.
 *
 * Refused while a project names it ({@see TenderTypeDeletionGuard}).
 */
class DeleteTenderTypeCommand
{
    public function __construct(
        private readonly TenderTypeRepository $tenderTypes,
        private readonly TenderTypeDeletionGuard $guard,
    ) {}

    public function handle(TenderType $tenderType): CommandResult
    {
        $blocker = $this->guard->blocker($tenderType);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->tenderTypes->delete($tenderType);

        return CommandResult::ok($tenderType);
    }
}
