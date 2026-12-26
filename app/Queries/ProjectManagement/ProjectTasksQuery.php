<?php

declare(strict_types=1);

namespace App\Queries\ProjectManagement;

use App\Commands\ProjectManagement\ProjectTaskGuard;
use App\Http\Resources\ProjectManagement\ProjectTaskResource;
use App\Models\Admin\Role;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use Illuminate\Http\Request;

/**
 * A project's tasks as its details page shows them (owner, 2026-12-26). Each
 * row — and each entry of its thread — carries the `can_*` flags this reader
 * may act with now, worked out by the same guards and permissions the writes
 * use, so a button never offers what the server would refuse. As
 * {@see TenderDocumentsQuery}, the permission and the stage and team rules all
 * count; a deleted project allows nothing.
 */
class ProjectTasksQuery
{
    public function __construct(
        private readonly ProjectTaskRepository $tasks,
        private readonly ProjectTaskGuard $guard,
        private readonly Request $request,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(Project $project, ?User $actor, bool $trashed = false): array
    {
        $writable = ! $trashed && ! $project->trashed() && $this->guard->stageBlocker($project) === null;
        $mayReport = $writable && (bool) $actor?->can('projects.management.tasks.report');
        $mayReview = $writable && (bool) $actor?->can('projects.management.tasks.review') && $this->guard->reviewBlocker($project, $actor) === null;
        $mayDelete = $writable && (bool) $actor?->can('projects.management.tasks.delete');
        $mayComment = $writable && $this->guard->teamBlocker($project, $actor) === null;

        return array_values($this->tasks->forProject($project, $trashed)
            ->map(function (ProjectTask $task) use ($project, $actor, $mayReport, $mayReview, $mayDelete, $mayComment): array {
                $row = ProjectTaskResource::make($task)->toArray($this->request);
                $comments = $task->comments->values();

                $row['comments'] = $comments->map(fn (ProjectTaskComment $comment, int $index): array => [
                    ...$row['comments'][$index],
                    'can_delete' => $this->commentDeletable($project, $comment, $actor),
                ])->all();

                return [
                    ...$row,
                    'can_report' => $mayReport && $this->guard->reportBlocker($project, $task, $actor) === null,
                    'can_review' => $mayReview,
                    'can_delete' => $mayDelete,
                    'can_comment' => $mayComment,
                ];
            })
            ->all());
    }

    private function commentDeletable(Project $project, ProjectTaskComment $comment, ?User $actor): bool
    {
        if (! $comment->kind->isDeletable()) {
            return false;
        }

        return (bool) $actor?->hasRole(Role::SUPER_ADMIN)
            || $comment->inserted_by === $actor?->id
            || $project->manager_employee_id === $actor?->employee?->id;
    }
}
