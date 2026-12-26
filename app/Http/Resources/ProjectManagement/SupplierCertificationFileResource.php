<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\SupplierCertificationFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One scanned file on a supplier's held certification, as the Certifications
 * dialog reads it (owner, 2026-12-26) — as {@see TenderDocumentResource}
 * shows a tender document's own files. The stored path never leaves the
 * server: a file is opened through the gated routes by its id.
 *
 * @mixin SupplierCertificationFile
 */
class SupplierCertificationFileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'mime' => $this->mime,
            'size' => $this->size,
            'viewable' => $this->isViewable(),
            'uploaded_by' => $this->insertedBy?->name,
            'uploaded_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
