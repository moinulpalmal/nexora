<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderDocumentNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Add a paper to a project's tender checklist (owner, 2026-12-23).
 *
 * Refused unless the project is Upcoming, for a name the project already has,
 * for a responsible member who is not on its team and for a deadline after the
 * tender's submission date ({@see TenderDocumentGuard}). The document is recorded
 * on the *project's* history as a `tender-documents-changed` entry (ARCHITECTURE.md
 * §9.3), and whoever was made responsible — and the manager — is told through
 * the bell, best effort.
 */
class CreateTenderDocumentCommand
{
    public function __construct(
        private readonly TenderDocumentRepository $documents,
        private readonly TenderDocumentGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly TenderDocumentNotifier $notifier,
    ) {}

    public function handle(Project $project, TenderDocumentData $data, ?User $actor = null): CommandResult
    {
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->dataBlocker($project, $data);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $document = DB::transaction(function () use ($project, $data): TenderDocument {
            $document = $this->documents->create($project, $data)->load('member.employee');

            $this->audits->record($project, AuditEvent::TenderDocumentsChanged, [], TenderDocumentAudit::snapshot($document));

            return $document;
        });

        if ($document->project_member_id !== null) {
            $this->notifier->assigned($document, $actor);
        }

        return CommandResult::ok($document);
    }
}
