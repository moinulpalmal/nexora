<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\DepartmentData;
use App\Repositories\Hrm\DepartmentRepository;

/**
 * Create a department in the given company — the actor's selected company from
 * the form, the staged import's company from a sheet. Never a value the
 * browser sent (ARCHITECTURE.md §9.10).
 */
class CreateDepartmentCommand
{
    public function __construct(private readonly DepartmentRepository $departments) {}

    public function handle(int $companyId, DepartmentData $data): CommandResult
    {
        return CommandResult::ok($this->departments->create($companyId, $data));
    }
}
