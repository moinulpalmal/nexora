<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderDocumentData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderDocumentNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Change a tender document (owner, 2026-12-23) under the rules of
 * {@see CreateTenderDocumentCommand}. Saving nothing new writes nothing and
 * records nothing; the project's history keeps before and after. A **new**
 * responsible member is told through the bell.
 */
class UpdateTenderDocumentCommand
{
    public function __construct(
        private readonly TenderDocumentRepository $documents,
        private readonly TenderDocumentGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly TenderDocumentNotifier $notifier,
    ) {}

    public function handle(TenderDocument $document, TenderDocumentData $data, ?User $actor = null): CommandResult
    {
        $project = $document->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->dataBlocker($project, $data, $document->id);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $previousMemberId = $document->project_member_id;

        DB::transaction(function () use ($project, $document, $data): void {
            $document->loadMissing('member.employee');
            $before = TenderDocumentAudit::snapshot($document);

            $this->documents->update($document, $data);

            $document->load('member.employee');

            $this->audits->recordChange($project, AuditEvent::TenderDocumentsChanged, $before, TenderDocumentAudit::snapshot($document));
        });

        if ($document->project_member_id !== null && $document->project_member_id !== $previousMemberId) {
            $this->notifier->assigned($document, $actor);
        }

        return CommandResult::ok($document);
    }
}
