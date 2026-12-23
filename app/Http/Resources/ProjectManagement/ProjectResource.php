<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of a projects list, in the shape the page's table reads
 * (ARCHITECTURE.md §7). A later JSON API serves the same rows from here.
 *
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'client_id' => $this->client_id,
            'client_name' => $this->client->name,
            'tender_type_id' => $this->tender_type_id,
            'tender_security_amount' => $this->tender_security_amount,
            // As `datetime-local` takes it: the typed value, never shifted by a zone.
            'tender_submission_at' => $this->tender_submission_at?->format('Y-m-d\TH:i'),
            'tender_description' => $this->tender_description,
            'manager_employee_id' => $this->manager_employee_id,
            'manager_name' => $this->manager->name,
            'billing_method' => $this->billing_method->value,
            'currency' => $this->currency,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'budget' => $this->budget,
            'description' => $this->description,
            'stage' => $this->stage->value,
            'status' => $this->status->value,
            'created_at' => $this->created_at?->toDateString(),
            'deleted_at' => $this->deleted_at?->toDateString(),
        ];
    }
}
