<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * Move the ticked projects to one stage, each through
 * {@see ChangeProjectStageCommand} so every row keeps its own guard — including
 * the reopen rule — and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkChangeProjectStageCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ChangeProjectStageCommand $change,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids, ProjectStage $to, bool $mayReopen): CommandResult
    {
        return $this->eachRow(
            $this->projects->activeByIds($ids),
            fn (Project $project): CommandResult => $this->change->handle($project, $to, $mayReopen),
            fn (Project $project): string => $project->code,
        );
    }
}
