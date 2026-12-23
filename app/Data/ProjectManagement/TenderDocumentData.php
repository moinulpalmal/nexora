<?php

namespace App\Data\ProjectManagement;

/**
 * The validated input of one tender-document write (ARCHITECTURE.md §7).
 *
 * It carries no project and no company — the project is the route's, and the
 * row takes its company from it. `upload_deadline` is a `Y-m-d` date.
 */
final readonly class TenderDocumentData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?string $remarks,
        public string $upload_deadline,
        public ?int $project_member_id,
    ) {}
}
