<?php

declare(strict_types=1);

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\ProjectTask;

/**
 * How the project's history describes a task, written once so the create,
 * update, delete, restore, force-delete, report and review commands record
 * the same keys and the history can show before and after side by side
 * (ARCHITECTURE.md §9.3; owner, 2026-12-26). The task's own `assignee` must be
 * loaded.
 */
final class ProjectTaskAudit
{
    /**
     * @return array<string, mixed>
     */
    public static function snapshot(ProjectTask $task): array
    {
        $assignee = $task->assignee;

        return [
            'name' => $task->name,
            'description' => $task->description,
            'remarks' => $task->remarks,
            'deadline' => $task->deadline->format('Y-m-d'),
            // The assignee is never null — `assignee_employee_id` is NOT NULL
            // and `restrictOnDelete` (ARCHITECTURE.md §9.14).
            'assignee' => sprintf('%s (%s)', $assignee->name, $assignee->employee_code),
            'status' => $task->status->label(),
        ];
    }
}
