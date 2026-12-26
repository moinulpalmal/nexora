<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;

/**
 * Remove a certification from a supplier's record (owner, 2026-12-26). A hard
 * delete: its scanned files cascade with the row, so the bytes — which the
 * database cannot delete — are removed from disk once the row itself is gone.
 * What it was stays in the supplier's history. The certification's own
 * `files` and `certification` (for the label) must be loaded.
 */
class DeleteSupplierCertificationCommand
{
    public function __construct(
        private readonly SupplierCertificationRepository $supplierCertifications,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(SupplierCertification $certification): CommandResult
    {
        $supplier = $certification->supplier;
        $label = $certification->auditLabel();
        $paths = array_values($certification->files
            ->map(fn (SupplierCertificationFile $file): string => $file->path)
            ->all());

        $this->supplierCertifications->delete($certification);

        $this->audits->record($supplier, AuditEvent::CertificationsChanged, [
            'removed' => [$label],
        ], []);

        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
