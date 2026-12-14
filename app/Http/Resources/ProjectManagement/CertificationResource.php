<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\Certification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the certifications list, in the shape the page's table reads
 * (ARCHITECTURE.md §7). A later JSON API serves the same rows from here.
 *
 * @mixin Certification
 */
class CertificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'certification_category_id' => $this->certification_category_id,
            'category_name' => $this->category->name,
            'code' => $this->code,
            'name' => $this->name,
            'issuing_body' => $this->issuing_body,
            'version' => $this->version,
            'description' => $this->description,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
