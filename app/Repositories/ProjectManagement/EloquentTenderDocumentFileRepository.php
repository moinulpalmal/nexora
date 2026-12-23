<?php

namespace App\Repositories\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use Illuminate\Support\Collection;

/**
 * The tender_document_files table over Eloquent, written through the model so
 * `ActorObserver` stamps who uploaded each file.
 */
class EloquentTenderDocumentFileRepository implements TenderDocumentFileRepository
{
    public function pathsForDocuments(array $documentIds): array
    {
        return array_values(TenderDocumentFile::withoutGlobalScopes()
            ->whereIn('tender_document_id', $documentIds)
            ->pluck('path')
            ->all());
    }

    public function forDocument(TenderDocument $document): Collection
    {
        return TenderDocumentFile::query()->where('tender_document_id', $document->id)->orderBy('id')->get();
    }

    public function create(TenderDocument $document, string $originalName, string $path, string $mime, int $size): TenderDocumentFile
    {
        $file = new TenderDocumentFile;
        $file->tender_document_id = $document->id;
        $file->company_id = $document->company_id;
        $file->original_name = $originalName;
        $file->path = $path;
        $file->mime = $mime;
        $file->size = $size;
        $file->save();

        return $file;
    }

    public function delete(TenderDocumentFile $file): void
    {
        $file->delete();
    }
}
