<?php

namespace App\Http\Resources\Admin;

use App\Models\Admin\Country;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the countries list, in the shape the page's table reads
 * (ARCHITECTURE.md §7). A later JSON API serves the same rows from here.
 *
 * @mixin Country
 */
class CountryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'iso2' => $this->iso2,
            'iso3' => $this->iso3,
            'numeric_code' => $this->numeric_code,
            'dial_code' => $this->dial_code,
            'currency_code' => $this->currency_code,
            'nationality' => $this->nationality,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
