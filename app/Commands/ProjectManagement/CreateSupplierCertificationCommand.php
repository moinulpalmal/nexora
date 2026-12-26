<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierCertificationData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Add a certification to a supplier's record (owner, 2026-12-26): a catalogue
 * certification plus its certificate number, issued and expiry dates and
 * remarks — its files are uploaded separately ({@see UploadSupplierCertificationFilesCommand}).
 * Recorded on the *supplier's* history as a `certifications-changed` entry
 * (ARCHITECTURE.md §9.3).
 */
class CreateSupplierCertificationCommand
{
    public function __construct(
        private readonly SupplierCertificationRepository $supplierCertifications,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Supplier $supplier, SupplierCertificationData $data): CommandResult
    {
        $certification = $this->supplierCertifications->create($supplier, $data);

        $this->audits->record($supplier, AuditEvent::CertificationsChanged, [], [
            'added' => [$certification->auditLabel()],
        ]);

        return CommandResult::ok($certification);
    }
}
