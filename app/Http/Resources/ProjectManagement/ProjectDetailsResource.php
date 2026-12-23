<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\Project;
use Illuminate\Http\Request;

/**
 * One project as its details page reads it: the list row, plus the names and
 * contact details of what it points at and who wrote it.
 *
 * The contacts are named field by field on purpose. Anyone who may view
 * projects reads them, so an employee's salary and personal number never travel
 * with their name (owner, 2026-12-23).
 *
 * @mixin Project
 */
class ProjectDetailsResource extends ProjectResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'tender_type_name' => $this->tenderType?->name,
            'client' => [
                'code' => $this->client->code,
                'name' => $this->client->name,
                'contact_person' => $this->client->contact_person,
                'phone' => $this->client->phone,
                'email' => $this->client->email,
            ],
            'manager' => [
                'employee_code' => $this->manager->employee_code,
                'name' => $this->manager->name,
                'designation' => $this->manager->designation->name,
                'phone' => $this->manager->official_mobile_no,
                'email' => $this->manager->email,
            ],
            // Moments, not the list's plain dates: the page shows them in the
            // reader's own time.
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'created_by' => $this->insertedBy?->name,
            'updated_by' => $this->lastUpdatedBy?->name,
        ];
    }
}
