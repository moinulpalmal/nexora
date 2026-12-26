<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Supplier;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;

/**
 * Delete a supplier for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14); its
 * certifications are part of the supplier and go with it
 * (`supplier_certifications.supplier_id` cascades), so the uploaded certificate
 * files — bytes the database cannot delete — are removed from the disk once
 * the supplier is gone.
 */
class ForceDeleteSupplierCommand
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly SupplierCertificationFileRepository $certificationFiles,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Supplier $supplier): CommandResult
    {
        $paths = $this->certificationFiles->pathsForSupplier($supplier);

        $this->audits->record($supplier, AuditEvent::ForceDeleted, [
            'code' => $supplier->code,
            'name' => $supplier->name,
            'address' => $supplier->address,
            'description' => $supplier->description,
            'contact_person' => $supplier->contact_person,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'tin' => $supplier->tin,
            'bin' => $supplier->bin,
            'trade_license_no' => $supplier->trade_license_no,
            'bank_name' => $supplier->bank_name,
            'bank_branch' => $supplier->bank_branch,
            'bank_account_name' => $supplier->bank_account_name,
            'bank_account_number' => $supplier->bank_account_number,
            'bank_routing_number' => $supplier->bank_routing_number,
            'company_id' => $supplier->company_id,
        ]);

        $this->suppliers->forceDelete($supplier);
        $this->storage->delete($paths);

        return CommandResult::ok();
    }
}
