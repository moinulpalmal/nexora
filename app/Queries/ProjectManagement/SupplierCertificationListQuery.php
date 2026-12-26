<?php

namespace App\Queries\ProjectManagement;

use App\Http\Resources\ProjectManagement\SupplierCertificationResource;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use Illuminate\Http\Request;

/**
 * A supplier's held certifications, as the Certifications dialog shows them
 * (owner, 2026-12-26) — as {@see TenderDocumentsQuery}. The whole set, not a
 * page: a supplier holds few enough certifications that the dialog needs no
 * pagination.
 */
class SupplierCertificationListQuery
{
    public function __construct(
        private readonly SupplierCertificationRepository $certifications,
        private readonly Request $request,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(Supplier $supplier): array
    {
        return array_values($this->certifications->forSupplier($supplier)
            ->map(fn (SupplierCertification $certification): array => SupplierCertificationResource::make($certification)->toArray($this->request))
            ->all());
    }
}
