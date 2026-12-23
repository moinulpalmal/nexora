<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderDocumentStorage;
use Illuminate\Support\Facades\DB;

/**
 * Remove a tender document and every file uploaded to it (owner, 2026-12-23). A
 * hard delete: the row cascades its file rows and the stored bytes are deleted
 * once the transaction has committed. Refused unless the project is Upcoming.
 * What it was — and the names of its files — stays in the project's history.
 *
 * Nothing references a document, so there is no deletion guard (§9.14).
 */
class DeleteTenderDocumentCommand
{
    public function __construct(
        private readonly TenderDocumentRepository $documents,
        private readonly TenderDocumentFileRepository $files,
        private readonly TenderDocumentGuard $guard,
        private readonly TenderDocumentStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(TenderDocument $document): CommandResult
    {
        $project = $document->project;
        $blocker = $this->guard->stageBlocker($project);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $paths = [];

        DB::transaction(function () use ($project, $document, &$paths): void {
            $document->load('member.employee');
            $files = $this->files->forDocument($document);
            $paths = $this->files->pathsForDocuments([$document->id]);

            $this->documents->delete($document);

            $this->audits->record($project, AuditEvent::TenderDocumentsChanged, [
                ...TenderDocumentAudit::snapshot($document),
                'files' => $files->map(fn (TenderDocumentFile $file): string => $file->original_name)->all(),
            ], []);
        });

        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
