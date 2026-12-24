<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;

/**
 * How the project's history describes a tender document, written once so the
 * create, update and delete commands record the same keys and the history can
 * show before and after side by side (ARCHITECTURE.md §9.3). The document's own
 * `member.employee` must be loaded.
 */
final class TenderDocumentAudit
{
    /**
     * @return array<string, mixed>
     */
    public static function snapshot(TenderDocument $document): array
    {
        $employee = $document->member?->employee;

        return [
            'tender_document' => $document->name,
            'description' => $document->description,
            'remarks' => $document->remarks,
            'upload_deadline' => $document->upload_deadline->format('Y-m-d'),
            'responsible' => $employee !== null ? sprintf('%s (%s)', $employee->name, $employee->employee_code) : null,
        ];
    }
}
