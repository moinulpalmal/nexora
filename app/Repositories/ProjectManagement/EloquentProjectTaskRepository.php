<?php

declare(strict_types=1);

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use Illuminate\Support\Collection;

/**
 * The project_tasks table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3). The rows are not audited
 * themselves — the command records lifecycle changes on the project.
 */
class EloquentProjectTaskRepository implements ProjectTaskRepository
{
    public function forProject(Project $project, bool $trashed = false): Collection
    {
        return ProjectTask::query()
            ->where('project_id', $project->id)
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->with(['member.employee', 'assignee', 'comments.files', 'comments.insertedBy:id,name'])
            ->orderByDesc('id')
            ->get();
    }

    public function openBelowRank(Project $project, int $targetRank): Collection
    {
        return ProjectTask::query()
            ->where('project_id', $project->id)
            ->openBelowRank($targetRank)
            ->get();
    }

    public function create(Project $project, ProjectMember $member, ProjectTaskData $data): ProjectTask
    {
        $task = new ProjectTask($this->attributes($data));
        $task->project_id = $project->id;
        $task->company_id = $project->company_id;
        $task->project_member_id = $member->id;
        $task->assignee_employee_id = $member->employee_id;
        $task->stage = $project->stage;
        $task->status = ProjectTaskStatus::Pending;
        $task->save();

        return $task;
    }

    public function update(ProjectTask $task, ProjectMember $member, ProjectTaskData $data): void
    {
        $task->fill($this->attributes($data));
        $task->project_member_id = $member->id;
        $task->assignee_employee_id = $member->employee_id;
        $task->save();
    }

    public function delete(ProjectTask $task): void
    {
        $task->delete();
    }

    public function restore(ProjectTask $task): void
    {
        $task->restore();
    }

    public function forceDelete(ProjectTask $task): void
    {
        $task->forceDelete();
    }

    public function setStatus(ProjectTask $task, ProjectTaskStatus $status): void
    {
        $task->status = $status;
        $task->save();
    }

    public function openCountForMember(int $memberId): int
    {
        return ProjectTask::withoutGlobalScopes()
            ->where('project_member_id', $memberId)
            ->where('status', '!=', ProjectTaskStatus::Completed->value)
            ->count();
    }

    public function countOutsideDates(Project $project, ?string $startDate, ?string $endDate): int
    {
        if ($startDate === null && $endDate === null) {
            return 0;
        }

        return ProjectTask::query()
            ->where('project_id', $project->id)
            ->where(function ($query) use ($startDate, $endDate): void {
                if ($startDate !== null) {
                    $query->orWhere('deadline', '<', $startDate);
                }

                if ($endDate !== null) {
                    $query->orWhere('deadline', '>', $endDate);
                }
            })
            ->count();
    }

    public function reassignOpen(int $fromMemberId, ProjectMember $toMember): Collection
    {
        return ProjectTask::withoutGlobalScopes()
            ->where('project_member_id', $fromMemberId)
            ->where('status', '!=', ProjectTaskStatus::Completed->value)
            ->get()
            ->each(function (ProjectTask $task) use ($toMember): void {
                $task->project_member_id = $toMember->id;
                $task->assignee_employee_id = $toMember->employee_id;
                $task->save();
            });
    }

    public function dueForReminder(string $until): Collection
    {
        return ProjectTask::withoutGlobalScopes()
            ->where('status', '!=', ProjectTaskStatus::Completed->value)
            ->whereNull('deleted_at')
            ->whereDate('deadline', '<=', $until)
            ->whereHas('project', fn ($query) => $query
                ->withoutGlobalScopes()
                ->whereNull('deleted_at'))
            ->with([
                'project' => fn ($query) => $query->withoutGlobalScopes(),
                'project.manager.user',
                'member' => fn ($query) => $query->withoutGlobalScopes(),
                'member.employee.user',
            ])
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ProjectTaskData $data): array
    {
        return [
            'name' => $data->name,
            'description' => $data->description,
            'remarks' => $data->remarks,
            'deadline' => $data->deadline,
        ];
    }
}
