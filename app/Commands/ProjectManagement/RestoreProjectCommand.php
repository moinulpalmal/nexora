<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Bring a soft-deleted project back, in the stage it was deleted from. Nothing
 * guards it: its number stayed reserved while it was away, so there is nothing
 * to clash with.
 */
class RestoreProjectCommand
{
    public function __construct(private readonly ProjectRepository $projects) {}

    public function handle(Project $project): CommandResult
    {
        $this->projects->restore($project);

        return CommandResult::ok($project);
    }
}
