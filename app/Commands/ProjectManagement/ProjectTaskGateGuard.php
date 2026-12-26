<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectTask;
use App\Repositories\ProjectManagement\ProjectTaskRepository;

/**
 * Unfinished work blocks a project from advancing (owner, 2026-12-26): a move
 * to a stage of a **strictly higher rank** ({@see ProjectStage::rank()}) is
 * refused while any task of a **lower** rank is still open. Moving backwards,
 * to On Hold, or to Cancelled is never gated — ending or pausing a project is
 * always free, and pausing cannot be used to slip past the gate, because On
 * Hold shares Running's rank.
 *
 * A stage with no tasks moves freely: a project nobody has written tasks for
 * behaves exactly as it did before this guard existed. **Binds a super admin
 * too** (ARCHITECTURE.md §9.1) — the only way past is to complete, reassign
 * or delete the blocking tasks.
 */
class ProjectTaskGateGuard
{
    public function __construct(private readonly ProjectTaskRepository $tasks) {}

    public function blocker(Project $project, ProjectStage $to): ?string
    {
        $targetRank = $to->rank();

        if ($targetRank === null || $project->stage->rank() === null || $targetRank <= $project->stage->rank()) {
            return null;
        }

        $open = $this->tasks->openBelowRank($project, $targetRank);

        if ($open->isEmpty()) {
            return null;
        }

        $byStage = $open->groupBy(fn (ProjectTask $task): string => $task->stage->label());

        $parts = $byStage->map(
            fn ($tasks, string $label): string => trans_choice(':count open task in :stage|:count open tasks in :stage', $tasks->count(), ['count' => $tasks->count(), 'stage' => $label]),
        )->values()->all();

        return __(':parts. Complete them first.', ['parts' => implode('; ', $parts)]);
    }
}
