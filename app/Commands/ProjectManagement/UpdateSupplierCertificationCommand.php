<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\SupplierCertificationData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCertification;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Change a supplier's certification (owner, 2026-12-26) under the rules of
 * {@see CreateSupplierCertificationCommand}. The supplier's history keeps
 * before and after.
 */
class UpdateSupplierCertificationCommand
{
    public function __construct(
        private readonly SupplierCertificationRepository $supplierCertifications,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(SupplierCertification $certification, SupplierCertificationData $data): CommandResult
    {
        $supplier = $certification->supplier;
        $before = $certification->auditLabel();

        $updated = $this->supplierCertifications->update($certification, $data);

        $after = $updated->auditLabel();

        $this->audits->recordChange(
            $supplier,
            AuditEvent::CertificationsChanged,
            ['certification' => $before],
            ['certification' => $after],
        );

        return CommandResult::ok($updated);
    }
}
