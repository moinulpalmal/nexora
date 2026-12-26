<?php

declare(strict_types=1);

namespace App\Data\ProjectManagement;

/**
 * The validated input of one thread entry (ARCHITECTURE.md §7). `kind` is
 * never the caller's to choose freely: each command that writes one
 * (`AddProjectTaskCommentCommand`, `ReportProjectTaskCommand`, …) sets the
 * fixed kind its own act produces — a form only ever posts a plain comment or
 * a report's body.
 */
final readonly class ProjectTaskCommentData
{
    public function __construct(
        public ?string $body,
    ) {}
}
