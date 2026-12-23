<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One tender document as the Project Details page reads it, with its responsible
 * member and its files (owner, 2026-12-23). The member's employee is named field
 * by field, so no salary or personal number travels with the name (as
 * {@see ProjectMemberResource}). The stored path never leaves the server: a file
 * is opened through the gated routes by its id.
 *
 * @mixin TenderDocument
 */
class TenderDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $employee = $this->member?->employee;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'remarks' => $this->remarks,
            'upload_deadline' => $this->upload_deadline->format('Y-m-d'),
            'project_member_id' => $this->project_member_id,
            'responsible' => $employee === null ? null : [
                'name' => $employee->name,
                'employee_code' => $employee->employee_code,
            ],
            'state' => $this->state(),
            'files' => $this->files->map(fn (TenderDocumentFile $file): array => [
                'id' => $file->id,
                'name' => $file->original_name,
                'mime' => $file->mime,
                'size' => $file->size,
                'viewable' => $file->isViewable(),
                'uploaded_by' => $file->insertedBy?->name,
                'uploaded_at' => $file->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
