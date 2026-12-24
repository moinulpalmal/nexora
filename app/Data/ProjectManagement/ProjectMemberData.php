<?php

namespace App\Data\ProjectManagement;

/**
 * The validated input of one project-member write (ARCHITECTURE.md §7): an
 * employee and the role they hold on this project.
 *
 * It carries no project and no company — the project is the route's, and the
 * member row takes its company from it.
 */
final readonly class ProjectMemberData
{
    public function __construct(
        public int $employee_id,
        public string $role,
    ) {}
}
