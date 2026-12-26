<?php

declare(strict_types=1);

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\ProjectTask;
use App\Models\User;
use App\Notifications\ProjectManagement\ProjectTaskAssigned;
use App\Notifications\ProjectManagement\ProjectTaskDeadlineReminder;
use App\Notifications\ProjectManagement\ProjectTaskReviewed;
use App\Notifications\ProjectManagement\ProjectTaskSubmitted;
use Throwable;

/**
 * Who hears about a project task, and how (owner, 2026-12-26): the assignee
 * on being assigned or reviewed, the project's manager on a submitted report,
 * and both on the deadline reminder — each only through an employee who has
 * an active sign-in account (ARCHITECTURE.md §9.7). Best effort: a failed
 * push is reported and never undoes the write that caused it.
 */
class ProjectTaskNotifier
{
    /**
     * Tell the assignee they were assigned or reassigned the task, except
     * whoever made the change.
     */
    public function assigned(ProjectTask $task, ?User $actor): void
    {
        $user = $this->account($task->member?->employee->user, $actor);

        if ($user === null) {
            return;
        }

        $this->send($user, new ProjectTaskAssigned(
            __('New task: :task', ['task' => $task->name]),
            __('You were assigned :task on :project. Deadline: :deadline.', [
                'task' => $task->name,
                'project' => $task->project->code,
                'deadline' => $task->deadline->format('Y-m-d'),
            ]),
            $this->url($task),
        ));
    }

    /**
     * Tell the project's manager a report was filed, except when the manager
     * is the one who filed it.
     */
    public function submitted(ProjectTask $task, ?User $actor): void
    {
        $user = $this->account($task->project->manager->user, $actor);

        if ($user === null) {
            return;
        }

        $this->send($user, new ProjectTaskSubmitted(
            __('Report submitted: :task', ['task' => $task->name]),
            __(':who submitted a report for :task on :project.', [
                'who' => $task->assignee->name,
                'task' => $task->name,
                'project' => $task->project->code,
            ]),
            $this->url($task),
        ));
    }

    /**
     * Tell the assignee their report was accepted or returned, except when
     * they are the one who reviewed it.
     */
    public function reviewed(ProjectTask $task, bool $accepted, ?User $actor): void
    {
        $user = $this->account($task->member?->employee->user, $actor);

        if ($user === null) {
            return;
        }

        $this->send($user, new ProjectTaskReviewed(
            $accepted
                ? __('Task accepted: :task', ['task' => $task->name])
                : __('Task returned: :task', ['task' => $task->name]),
            $accepted
                ? __('Your report for :task on :project was accepted.', ['task' => $task->name, 'project' => $task->project->code])
                : __('Your report for :task on :project was returned.', ['task' => $task->name, 'project' => $task->project->code]),
            $this->url($task),
            $accepted ? 'success' : 'warning',
        ));
    }

    /**
     * The reminder for a task that is still open, `$days` days before its
     * deadline (zero on the day, negative once overdue) — to the assignee and
     * the project's manager, each only through an employee with an active
     * account.
     */
    public function reminder(ProjectTask $task, int $days): int
    {
        $project = $task->project;
        $when = match (true) {
            $days > 0 => __('is due in :days days', ['days' => $days]),
            $days === 0 => __('is due today'),
            default => __('is overdue by :days days', ['days' => abs($days)]),
        };

        $sent = 0;

        foreach ($this->recipients($task) as $user) {
            $this->send($user, new ProjectTaskDeadlineReminder(
                __('Task deadline reminder'),
                __(':task on :project :when.', [
                    'task' => $task->name,
                    'project' => $project->code,
                    'when' => $when,
                ]),
                $this->url($task),
                $days > 0 ? 'info' : 'warning',
            ));

            $sent++;
        }

        return $sent;
    }

    /**
     * The assignee's account and the manager's, each once, when it is active
     * and not deleted.
     *
     * @return list<User>
     */
    private function recipients(ProjectTask $task): array
    {
        $users = [
            $task->member?->employee->user,
            $task->project->manager->user,
        ];

        $recipients = [];

        foreach ($users as $user) {
            if ($user instanceof User && $user->isActive() && ! $user->trashed()) {
                $recipients[$user->id] = $user;
            }
        }

        return array_values($recipients);
    }

    private function account(?User $user, ?User $actor): ?User
    {
        if (! $user instanceof User || ! $user->isActive() || $user->trashed()) {
            return null;
        }

        if ($actor !== null && $user->is($actor)) {
            return null;
        }

        return $user;
    }

    private function url(ProjectTask $task): string
    {
        $project = $task->project;

        return route("projects.management.{$project->stage->value}.show", ['project' => $project, 'tab' => 'tasks'], absolute: false);
    }

    private function send(User $user, ProjectTaskAssigned|ProjectTaskSubmitted|ProjectTaskReviewed|ProjectTaskDeadlineReminder $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
