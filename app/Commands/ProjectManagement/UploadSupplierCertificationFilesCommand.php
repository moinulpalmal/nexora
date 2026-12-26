<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCertification;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Upload one or several scanned files to a supplier's certification (owner,
 * 2026-12-26). All or nothing: if a row cannot be written, the bytes already
 * stored are deleted. What type and size a file may be is the form request's.
 * The upload is recorded on the supplier's history with the file names.
 */
class UploadSupplierCertificationFilesCommand
{
    public function __construct(
        private readonly SupplierCertificationFileRepository $files,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<UploadedFile>  $uploadedFiles
     */
    public function handle(SupplierCertification $certification, array $uploadedFiles): CommandResult
    {
        if ($uploadedFiles === []) {
            return CommandResult::refused(__('Choose at least one file to upload.'));
        }

        $supplier = $certification->supplier;
        $stored = [];

        try {
            DB::transaction(function () use ($supplier, $certification, $uploadedFiles, &$stored): void {
                $metas = [];

                foreach ($uploadedFiles as $upload) {
                    $meta = $this->storage->store($upload, ProjectFileStorage::SUPPLIER_CERTIFICATIONS_DIRECTORY);
                    $stored[] = $meta['path'];
                    $metas[] = $meta;
                }

                $this->files->createMany($certification, $metas);

                $this->audits->record($supplier, AuditEvent::CertificationsChanged, [], [
                    'certification' => $certification->auditLabel(),
                    'files_uploaded' => array_map(fn (UploadedFile $upload): string => $upload->getClientOriginalName(), $uploadedFiles),
                ]);
            });
        } catch (Throwable $exception) {
            $this->storage->delete($stored);

            throw $exception;
        }

        return CommandResult::bulk(count($uploadedFiles), []);
    }
}
