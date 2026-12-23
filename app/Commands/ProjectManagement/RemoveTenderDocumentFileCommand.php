<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderDocumentStorage;
use Illuminate\Support\Facades\DB;

/**
 * Remove one uploaded file (owner, 2026-12-23): its row, then its bytes. Refused
 * unless the project is Upcoming and the actor may upload to the document
 * ({@see TenderDocumentUploadGuard}). The removal stays in the project's history.
 * Removing the last file returns the document to Pending or Overdue.
 */
class RemoveTenderDocumentFileCommand
{
    public function __construct(
        private readonly TenderDocumentFileRepository $files,
        private readonly TenderDocumentGuard $guard,
        private readonly TenderDocumentUploadGuard $uploadGuard,
        private readonly TenderDocumentStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(TenderDocumentFile $file, ?User $actor): CommandResult
    {
        $document = $file->document;
        $project = $document->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->uploadGuard->blocker($document, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        DB::transaction(function () use ($project, $document, $file): void {
            $this->files->delete($file);

            $this->audits->record($project, AuditEvent::TenderDocumentsChanged, [
                'tender_document' => $document->name,
                'files_removed' => [$file->original_name],
            ], []);
        });

        $this->storage->delete([$file->path]);

        return CommandResult::ok();
    }
}
