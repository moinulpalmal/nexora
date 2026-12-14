<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Soft delete a designation: it moves to Deleted and keeps its values reserved.
 *
 * Refused while anything still uses it ({@see DesignationDeletionGuard}).
 */
class DeleteDesignationCommand
{
    public function __construct(
        private readonly DesignationRepository $designations,
        private readonly DesignationDeletionGuard $guard,
    ) {}

    public function handle(Designation $designation): CommandResult
    {
        $blocker = $this->guard->blocker($designation);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->designations->delete($designation);

        return CommandResult::ok($designation);
    }
}
