<?php

declare(strict_types=1);

namespace App\Data\ProjectManagement;

use App\Models\ProjectManagement\ProjectMember;

/**
 * The validated input of one project-task write (ARCHITECTURE.md §7).
 *
 * It carries no project, no company and no stage — the project is the
 * route's, the company follows it, and the stage is stamped from the
 * project's current stage only when the task is created. The assignee is not
 * carried here either: it is a {@see ProjectMember}
 * the command has already resolved and validated through
 * `ProjectTaskGuard`, passed to the repository alongside this data so the
 * same member backs both the live `project_member_id` and the durable
 * `assignee_employee_id`.
 */
final readonly class ProjectTaskData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?string $remarks,
        public string $deadline,
    ) {}
}
