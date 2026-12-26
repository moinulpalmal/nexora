<?php

namespace App\Repositories\ProjectManagement;

use App\Enums\RecordStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use Illuminate\Support\Collection;

/**
 * The project_members table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3); a repository that reached for the
 * query builder would silently skip it. The rows are not audited themselves —
 * the command records the change on the project.
 */
class EloquentProjectMemberRepository implements ProjectMemberRepository
{
    public function forProject(Project $project): Collection
    {
        return ProjectMember::query()
            ->where('project_id', $project->id)
            ->with(['employee.designation', 'insertedBy:id,name'])
            ->orderBy('id')
            ->get();
    }

    public function employeeIdsIn(Project $project): array
    {
        return array_values(ProjectMember::query()
            ->where('project_id', $project->id)
            ->pluck('employee_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    public function activeEmployeeIdsIn(Project $project): array
    {
        return array_values(ProjectMember::query()
            ->where('project_id', $project->id)
            ->active()
            ->pluck('employee_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    public function addMany(Project $project, array $members): array
    {
        $added = [];

        foreach ($members as $data) {
            $member = new ProjectMember(['employee_id' => $data->employee_id, 'role' => $data->role]);
            $member->project_id = $project->id;
            $member->company_id = $project->company_id;
            $member->save();

            $added[] = $member->load('employee.designation');
        }

        return $added;
    }

    public function updateRole(ProjectMember $member, string $role): void
    {
        $member->update(['role' => $role]);
    }

    public function otherActiveMembers(Project $project, int $excludeMemberId): Collection
    {
        return ProjectMember::query()
            ->where('project_id', $project->id)
            ->active()
            ->whereKeyNot($excludeMemberId)
            ->with('employee.designation')
            ->orderBy('id')
            ->get();
    }

    public function deactivate(ProjectMember $member): void
    {
        $member->update(['status' => RecordStatus::Inactive]);
    }

    public function activate(ProjectMember $member): void
    {
        $member->update(['status' => RecordStatus::Active]);
    }

    public function countForEmployee(int $employeeId): int
    {
        return ProjectMember::withoutGlobalScopes()->where('employee_id', $employeeId)->active()->count();
    }
}
