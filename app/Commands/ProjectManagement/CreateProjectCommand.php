<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProjectData;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Create a project in the given company — the actor's selected company, never
 * a value the browser sent (ARCHITECTURE.md §9.10). It starts in Upcoming and
 * is numbered by the repository.
 */
class CreateProjectCommand
{
    public function __construct(private readonly ProjectRepository $projects) {}

    public function handle(int $companyId, ProjectData $data): CommandResult
    {
        return CommandResult::ok($this->projects->create($companyId, $data));
    }
}
