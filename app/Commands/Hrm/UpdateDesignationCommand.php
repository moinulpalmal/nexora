<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\DesignationData;
use App\Models\Hrm\Designation;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Edit a designation.
 */
class UpdateDesignationCommand
{
    public function __construct(private readonly DesignationRepository $designations) {}

    public function handle(Designation $designation, DesignationData $data): CommandResult
    {
        $this->designations->update($designation, $data);

        return CommandResult::ok($designation);
    }
}
