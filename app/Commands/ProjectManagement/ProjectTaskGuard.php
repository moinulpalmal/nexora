<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\Admin\Role;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Repositories\ProjectManagement\ProjectMemberRepository;

/**
 * The rules a project's tasks are held to (owner, 2026-12-26), written once so
 * the commands and the form requests cannot word them differently. Each is a
 * guard and not a gate, so it binds a super admin too (ARCHITECTURE.md §9.1)
 * — **except {@see self::teamBlocker()}**, the team lock, as
 * {@see TenderProductGuard::teamBlocker()}. Each answers with the sentence
 * that names what blocks the write, or `null` when it may go ahead. The
 * commands ask in this order: stage, team, data.
 */
class ProjectTaskGuard
{
    public function __construct(private readonly ProjectMemberRepository $members) {}

    /**
     * Nothing about a task is written on a deleted, Completed or Cancelled
     * project — read-only until it is reopened, as every other write on the
     * details page.
     */
    public function stageBlocker(Project $project): ?string
    {
        if ($project->trashed()) {
            return __('A deleted project cannot be changed. Restore it first.');
        }

        if ($project->stage->isClosed()) {
            return __('A :stage project cannot be changed. Reopen it first by moving it to another stage.', [
                'stage' => $project->stage->label(),
            ]);
        }

        return null;
    }

    /**
     * Who may **comment** on a task: the project's manager or an **active**
     * member of its team. Creating, editing and deleting a task need the
     * resource's own permission on top of this — this is the floor everyone
     * who may act on the project at all stands on.
     */
    public function teamBlocker(Project $project, ?User $actor): ?string
    {
        if ($actor?->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        $employeeId = $actor?->employee?->id;

        if ($employeeId !== null
            && ($project->manager_employee_id === $employeeId
                || in_array($employeeId, $this->members->activeEmployeeIdsIn($project), true))) {
            return null;
        }

        return __('Only the project manager or an active member of the team can act on this project\'s tasks.');
    }

    /**
     * Who may file a **report**: the task's own assignee, or the project's
     * manager filing on their behalf (owner, 2026-12-26) — the one place a
     * manager may act for someone else, because work reported verbally still
     * has to reach the thread. Reviewing (accepting or returning) is not
     * blocked by this: the manager may accept a report they filed themselves.
     *
     * **A completed task takes no further report** (owner, 2026-12-26): a new
     * one would send accepted work back to `submitted`. This part binds a
     * super admin too.
     */
    public function reportBlocker(Project $project, ProjectTask $task, ?User $actor): ?string
    {
        if ($task->status === ProjectTaskStatus::Completed) {
            return __('A completed task takes no further report.');
        }

        if ($actor?->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        $employeeId = $actor?->employee?->id;

        if ($employeeId !== null
            && ($project->manager_employee_id === $employeeId || $task->assignee_employee_id === $employeeId)) {
            return null;
        }

        return __('Only the assignee or the project manager can file this task\'s report.');
    }

    /**
     * Who may **review** a report (accept or return it): the project's
     * manager only — not the assignee, not any other team member (owner,
     * 2026-12-26). A super admin passes it.
     */
    public function reviewBlocker(Project $project, ?User $actor): ?string
    {
        if ($actor?->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        if ($actor?->employee?->id !== null && $project->manager_employee_id === $actor->employee->id) {
            return null;
        }

        return __('Only the project manager can review this task.');
    }

    public function dataBlocker(Project $project, ProjectMember $member, ProjectTaskData $data, ?string $previousDeadline, ?string $extensionReason): ?string
    {
        if ((int) $member->project_id !== (int) $project->id || ! $member->isActive()) {
            return __('Choose an active member of this project\'s team.');
        }

        return $this->deadlineBlocker($project, $data->deadline)
            ?? $this->extensionBlocker($previousDeadline, $data->deadline, $extensionReason);
    }

    /**
     * A deadline is not in the past and, when the project names dates, not
     * outside them. The task's form requests ask this too, so the refusal is
     * shown under the field and the dialog keeps what was typed.
     */
    public function deadlineBlocker(Project $project, string $deadline): ?string
    {
        if ($deadline < today()->toDateString()) {
            return __('The deadline cannot be in the past.');
        }

        if ($project->start_date !== null && $deadline < $project->start_date->toDateString()) {
            return __('The deadline cannot be before the project\'s start date (:date).', ['date' => $project->start_date->format('Y-m-d')]);
        }

        if ($project->end_date !== null && $deadline > $project->end_date->toDateString()) {
            return __('The deadline cannot be after the project\'s end date (:date).', ['date' => $project->end_date->format('Y-m-d')]);
        }

        return null;
    }

    /**
     * Moving a deadline **later** is an extension and needs a reason; moving it
     * earlier, or leaving it, is an ordinary edit. A new task has no previous
     * deadline.
     */
    public function extensionBlocker(?string $previousDeadline, string $deadline, ?string $reason): ?string
    {
        if ($previousDeadline !== null && $deadline > $previousDeadline && ($reason === null || trim($reason) === '')) {
            return __('Moving the deadline later needs a reason.');
        }

        return null;
    }
}
