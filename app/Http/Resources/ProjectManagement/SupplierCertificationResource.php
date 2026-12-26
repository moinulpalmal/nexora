<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One certification a supplier holds, as the Certifications dialog reads it
 * (owner, 2026-12-26): the catalogue certification it names, the certificate
 * number, when it was issued, when it expires, its scanned files, and who
 * last touched the row — as {@see ProjectDetailsResource} shows its own actor
 * stamps.
 *
 * @mixin SupplierCertification
 */
class SupplierCertificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certification_id' => $this->certification_id,
            'code' => $this->certification->code,
            'name' => $this->certification->name,
            'category_name' => $this->certification->category->name,
            'certificate_no' => $this->certificate_no,
            'issued_on' => $this->issued_on?->toDateString(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'expired' => $this->expiry_date !== null && $this->expiry_date->isPast(),
            'remarks' => $this->remarks,
            'files' => SupplierCertificationFileResource::collection($this->files),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->insertedBy?->name,
            'updated_by' => $this->lastUpdatedBy?->name,
        ];
    }
}
