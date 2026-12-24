<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\DesignationData;
use App\Repositories\Hrm\DesignationRepository;

/**
 * Create a designation. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateDesignationCommand
{
    public function __construct(private readonly DesignationRepository $designations) {}

    public function handle(DesignationData $data): CommandResult
    {
        return CommandResult::ok($this->designations->create($data));
    }
}
