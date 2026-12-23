<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a project for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteProjectCommand
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Project $project): CommandResult
    {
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
        ]);

        $this->projects->forceDelete($project);

        return CommandResult::ok();
    }
}
