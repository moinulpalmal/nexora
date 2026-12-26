<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Services\Admin\AuditRecorder;

/**
 * Write down that someone opened or downloaded a supplier's certificate file
 * (owner, 2026-12-26) — the one read the application audits, because a
 * certificate is confidential like a tender document. The entry is written on
 * the *supplier's* history, naming the certification, the file and the event
 * (`supplier-certificate-viewed` or `supplier-certificate-downloaded`).
 */
class RecordSupplierCertificateAccessCommand
{
    public function __construct(private readonly AuditRecorder $audits) {}

    public function handle(SupplierCertificationFile $file, AuditEvent $event): CommandResult
    {
        $certification = $file->certification;

        $this->audits->record($certification->supplier, $event, [], [
            'certification' => $certification->auditLabel(),
            'file' => $file->original_name,
        ]);

        return CommandResult::ok($file);
    }
}
