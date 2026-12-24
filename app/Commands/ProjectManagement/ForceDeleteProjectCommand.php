<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderDocument;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderDocumentStorage;

/**
 * Delete a project for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14); the
 * team and its tender documents are part of the project and go with it
 * (`project_members.project_id` and `tender_documents.project_id` cascade), so
 * the snapshot names who was on the team and which documents there were, and the
 * uploaded files — bytes the database cannot delete — are removed from the disk
 * once the project is gone.
 */
class ForceDeleteProjectCommand
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ProjectMemberRepository $members,
        private readonly TenderDocumentRepository $documents,
        private readonly TenderDocumentFileRepository $files,
        private readonly TenderDocumentStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Project $project): CommandResult
    {
        $documents = $this->documents->forProject($project);
        $paths = $this->files->pathsForDocuments(array_values(array_map(
            fn (TenderDocument $document): int => $document->id,
            $documents->all(),
        )));

        $this->audits->record($project, AuditEvent::ForceDeleted, [
            'code' => $project->code,
            'name' => $project->name,
            'client_id' => $project->client_id,
            'tender_type_id' => $project->tender_type_id,
            'tender_security_amount' => $project->tender_security_amount,
            'tender_submission_at' => $project->tender_submission_at?->format('Y-m-d H:i'),
            'tender_description' => $project->tender_description,
            'manager_employee_id' => $project->manager_employee_id,
            'billing_method' => $project->billing_method->value,
            'currency' => $project->currency,
            'budget' => $project->budget,
            'stage' => $project->stage->value,
            'company_id' => $project->company_id,
            'members' => $this->members->forProject($project)
                ->map(fn (ProjectMember $member): string => $member->auditLabel())
                ->values()
                ->all(),
            'tender_documents' => $documents->map(fn (TenderDocument $document): string => $document->auditLabel())->values()->all(),
        ]);

        $this->projects->forceDelete($project);
        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
