<?php

declare(strict_types=1);

namespace App\Repositories\ProjectManagement;

use App\Commands\ProjectManagement\ProjectTaskGateGuard;
use App\Data\ProjectManagement\ProjectTaskData;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use Illuminate\Support\Collection;

/**
 * Every project_tasks table read and write (ARCHITECTURE.md §7).
 *
 * Reads are the selected company's through the model's `company` scope,
 * except {@see self::openCountForMember()} and {@see self::reassignOpen()},
 * which answer a guard and a transfer with every scope removed.
 */
interface ProjectTaskRepository
{
    /**
     * A project's tasks, newest first, each with its assignee and member.
     *
     * @return Collection<int, ProjectTask>
     */
    public function forProject(Project $project, bool $trashed = false): Collection;

    /**
     * Whether a forward move to `$targetRank` is blocked: any task of a lower
     * rank that is not `completed` and not soft-deleted
     * ({@see ProjectTaskGateGuard}).
     *
     * @return Collection<int, ProjectTask>
     */
    public function openBelowRank(Project $project, int $targetRank): Collection;

    public function create(Project $project, ProjectMember $member, ProjectTaskData $data): ProjectTask;

    /**
     * `$member` is the task's assignee after the update — the same row when
     * the assignee is not changing, since `ProjectTaskUpdateRequest` always
     * resolves and validates it through `ProjectTaskGuard`.
     */
    public function update(ProjectTask $task, ProjectMember $member, ProjectTaskData $data): void;

    public function delete(ProjectTask $task): void;

    public function restore(ProjectTask $task): void;

    public function forceDelete(ProjectTask $task): void;

    /**
     * Set a task's status directly — `status` is not fillable
     * (owner, 2026-12-26): a report or a review changes it as a side effect
     * of the act, never as a field a form posts.
     */
    public function setStatus(ProjectTask $task, ProjectTaskStatus $status): void;

    /**
     * How many open (not completed) tasks the member carries, for
     * `DeactivateProjectMemberCommand` (§9.14) — every scope removed.
     */
    public function openCountForMember(int $memberId): int;

    /**
     * How many of the project's tasks have a deadline before `$startDate` or
     * after `$endDate` (either may be `null` to skip that side), for
     * `UpdateProjectCommand` (owner, 2026-12-26): a project's dates and its
     * tasks' deadlines can never disagree.
     */
    public function countOutsideDates(Project $project, ?string $startDate, ?string $endDate): int;

    /**
     * Move every open task of `$fromMemberId` to `$toMember`, both the live
     * assignment and the durable employee record (owner, 2026-12-26) — part of
     * deactivating a member whose unfinished work transfers in the same act.
     * A completed task is never moved: its author is permanent.
     *
     * @return Collection<int, ProjectTask> the tasks moved, deleted ones included
     */
    public function reassignOpen(int $fromMemberId, ProjectMember $toMember): Collection;

    /**
     * The tasks a reminder is due for: still open (not completed), not
     * soft-deleted, on a project that is not soft-deleted, with a deadline on
     * or before `$until`. Every company, because the scheduler has no
     * selected one.
     *
     * @return Collection<int, ProjectTask> with the project (and its
     *                                      manager's account) and the member
     *                                      (and the assignee's account)
     */
    public function dueForReminder(string $until): Collection;
}
