<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteProjectCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteProjectsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly DeleteProjectCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->projects->activeByIds($ids),
            fn (Project $project): CommandResult => $this->delete->handle($project),
            fn (Project $project): string => $project->code,
        );
    }
}
