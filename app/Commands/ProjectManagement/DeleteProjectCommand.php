<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Soft delete a project: it moves to Deleted and keeps its number reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14) —
 * milestones, tasks and timesheets will add one when they exist.
 */
class DeleteProjectCommand
{
    public function __construct(private readonly ProjectRepository $projects) {}

    public function handle(Project $project): CommandResult
    {
        $this->projects->delete($project);

        return CommandResult::ok($project);
    }
}
