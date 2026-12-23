<?php

namespace App\Repositories\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use Illuminate\Support\Collection;

/**
 * Every tender_document_files table read and write (ARCHITECTURE.md §7). The
 * bytes live on a disk and are `TenderDocumentStorage`'s; this is the row.
 */
interface TenderDocumentFileRepository
{
    /**
     * The stored paths of every file of the given documents, for deleting the
     * bytes before the rows go. Every scope removed.
     *
     * @param  list<int>  $documentIds
     * @return list<string>
     */
    public function pathsForDocuments(array $documentIds): array;

    /**
     * @return Collection<int, TenderDocumentFile>
     */
    public function forDocument(TenderDocument $document): Collection;

    public function create(TenderDocument $document, string $originalName, string $path, string $mime, int $size): TenderDocumentFile;

    public function delete(TenderDocumentFile $file): void;
}
