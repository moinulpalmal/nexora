<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Services\Admin\AuditRecorder;

/**
 * Write down that someone opened or downloaded a tender document's file (owner,
 * 2026-12-23) — the one read the application audits, because tender papers are
 * confidential. The entry is written on the *project's* history, naming the
 * document, the file and the event (`tender-document-viewed` or
 * `tender-document-downloaded`).
 */
class RecordTenderDocumentFileAccessCommand
{
    public function __construct(private readonly AuditRecorder $audits) {}

    public function handle(TenderDocumentFile $file, AuditEvent $event): CommandResult
    {
        $document = $file->document;

        $this->audits->record($document->project, $event, [], [
            'tender_document' => $document->name,
            'file' => $file->original_name,
        ]);

        return CommandResult::ok($file);
    }
}
