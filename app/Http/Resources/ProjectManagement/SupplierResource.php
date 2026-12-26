<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the suppliers list, in the shape the page's table reads
 * (ARCHITECTURE.md §7). A later JSON API serves the same rows from here.
 *
 * @mixin Supplier
 */
class SupplierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'supplier_category_id' => $this->supplier_category_id,
            'category_name' => $this->category->name,
            'country_id' => $this->country_id,
            'country_name' => $this->country?->name,
            'code' => $this->code,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'contact_person' => $this->contact_person,
            'phone' => $this->phone,
            'email' => $this->email,
            'tin' => $this->tin,
            'bin' => $this->bin,
            'trade_license_no' => $this->trade_license_no,
            'bank_name' => $this->bank_name,
            'bank_branch' => $this->bank_branch,
            'bank_account_name' => $this->bank_account_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_routing_number' => $this->bank_routing_number,
            'status' => $this->status->value,
            'certifications' => $this->whenLoaded('certifications', fn (): array => $this->certifications
                ->map(fn (SupplierCertification $certification): array => [
                    'id' => $certification->id,
                    'code' => $certification->certification->code,
                    'expiry_date' => $certification->expiry_date?->toDateString(),
                    'expired' => $certification->expiry_date !== null && $certification->expiry_date->isPast(),
                ])
                ->values()
                ->all()),
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
