<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProjectManagement\ProjectTask;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Services\ProjectManagement\ProjectTaskNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The daily reminder for project tasks that are still open (owner,
 * 2026-12-26), scheduled at 09:00 in `routes/console.php` beside
 * `tender-documents:send-reminders` (ARCHITECTURE.md §9.7).
 *
 * A task is reminded about three days before its deadline, on the day, and
 * every day it is overdue — and only while it is still open and its project
 * is not deleted (the repository's `dueForReminder()` holds that). Each
 * reminder goes to the assignee and to the project's manager, through an
 * employee with an active account ({@see ProjectTaskNotifier}).
 *
 * A console write: it changes no row, so there is nothing to audit.
 */
#[Signature('project-tasks:send-reminders')]
#[Description("Remind a task's assignee and manager that its deadline is near or past.")]
class SendProjectTaskReminders extends Command
{
    /** Days before the deadline at which the first reminder goes. */
    public const int LEAD_DAYS = 3;

    public function handle(ProjectTaskRepository $tasks, ProjectTaskNotifier $notifier): int
    {
        $today = today();
        $sent = 0;

        $due = $tasks->dueForReminder($today->copy()->addDays(self::LEAD_DAYS)->toDateString());

        foreach ($due as $task) {
            /** @var ProjectTask $task */
            $days = (int) $today->diffInDays($task->deadline, false);

            // Only the lead day, the day itself and every overdue day: the two
            // days in between stay quiet.
            if ($days > 0 && $days !== self::LEAD_DAYS) {
                continue;
            }

            $sent += $notifier->reminder($task, $days);
        }

        $this->components->info(sprintf('%d reminder%s sent.', $sent, $sent === 1 ? '' : 's'));

        return self::SUCCESS;
    }
}
