<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Bring a soft-deleted designation back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreDesignationCommand
{
    public function __construct(private readonly DesignationRepository $designations) {}

    public function handle(Designation $designation): CommandResult
    {
        $this->designations->restore($designation);

        return CommandResult::ok($designation);
    }
}
