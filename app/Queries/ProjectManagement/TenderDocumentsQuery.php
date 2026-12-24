<?php

namespace App\Queries\ProjectManagement;

use App\Commands\ProjectManagement\TenderDocumentGuard;
use App\Commands\ProjectManagement\TenderDocumentUploadGuard;
use App\Http\Resources\ProjectManagement\TenderDocumentResource;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use Illuminate\Http\Request;

/**
 * A project's tender documents as its details page shows them (owner,
 * 2026-12-23). Each row carries `can_upload` — whether *this* reader may add and
 * remove its files now — worked out by the same guards the write uses, so the
 * button never offers what the server would refuse. The permission, the stage and
 * who is responsible all count; a deleted project allows nothing.
 */
class TenderDocumentsQuery
{
    public function __construct(
        private readonly TenderDocumentRepository $documents,
        private readonly TenderDocumentGuard $guard,
        private readonly TenderDocumentUploadGuard $uploadGuard,
        private readonly Request $request,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(Project $project, ?User $actor): array
    {
        $writable = ! $project->trashed() && $this->guard->stageBlocker($project) === null;
        $mayUpload = $writable && (bool) $actor?->can('projects.management.tender-documents.upload');

        return array_values($this->documents->forProject($project)
            ->map(fn (TenderDocument $document): array => [
                ...TenderDocumentResource::make($document)->toArray($this->request),
                'can_upload' => $mayUpload && $this->uploadGuard->allows($document->setRelation('project', $project), $actor),
            ])
            ->all());
    }
}
