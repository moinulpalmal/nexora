<?php

namespace App\Http\Resources\Admin;

use App\Models\Admin\Company;
use App\Queries\Admin\CompanyListQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the companies list (ARCHITECTURE.md §7).
 *
 * The row the page reads also carries `deletion_blocker`, which is not a
 * column: {@see CompanyListQuery} adds it, because only
 * the guard can answer it.
 *
 * @mixin Company
 */
class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'short_code' => $this->short_code,
            'status' => $this->status->value,
            'users_count' => $this->users_count,
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
