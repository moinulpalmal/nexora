<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Upload one or several files to a tender document (owner, 2026-12-23). All or
 * nothing: if a row cannot be written, the bytes already stored are deleted.
 *
 * Refused unless the project is Upcoming and unless the actor is one the
 * document lets upload ({@see TenderDocumentUploadGuard}; a super admin passes it). What type and size a file may be is the form request's. The
 * upload is recorded on the project's history with the file names.
 */
class UploadTenderDocumentFilesCommand
{
    public function __construct(
        private readonly TenderDocumentFileRepository $files,
        private readonly TenderDocumentGuard $guard,
        private readonly TenderDocumentUploadGuard $uploadGuard,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(TenderDocument $document, array $uploads, ?User $actor): CommandResult
    {
        $project = $document->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->uploadGuard->blocker($document, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        if ($uploads === []) {
            return CommandResult::refused(__('Choose at least one file to upload.'));
        }

        $stored = [];

        try {
            DB::transaction(function () use ($project, $document, $uploads, &$stored): void {
                foreach ($uploads as $upload) {
                    $meta = $this->storage->store($upload, ProjectFileStorage::TENDER_DOCUMENTS_DIRECTORY);
                    $stored[] = $meta['path'];

                    $this->files->create($document, $meta['original_name'], $meta['path'], $meta['mime'], $meta['size']);
                }

                $this->audits->record($project, AuditEvent::TenderDocumentsChanged, [], [
                    'tender_document' => $document->name,
                    'files_uploaded' => array_map(fn (UploadedFile $upload): string => $upload->getClientOriginalName(), $uploads),
                ]);
            });
        } catch (Throwable $exception) {
            $this->storage->delete($stored);

            throw $exception;
        }

        return CommandResult::bulk(count($uploads), []);
    }
}
