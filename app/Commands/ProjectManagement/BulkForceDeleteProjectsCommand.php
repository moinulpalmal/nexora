<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteProjectCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteProjectsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ForceDeleteProjectCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->projects->trashedByIds($ids),
            fn (Project $project): CommandResult => $this->forceDelete->handle($project),
            fn (Project $project): string => $project->code,
        );
    }
}
