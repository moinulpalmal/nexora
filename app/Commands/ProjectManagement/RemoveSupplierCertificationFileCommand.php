<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Support\Facades\DB;

/**
 * Remove one uploaded certificate file (owner, 2026-12-26): its row, then its
 * bytes. The removal stays in the supplier's history.
 */
class RemoveSupplierCertificationFileCommand
{
    public function __construct(
        private readonly SupplierCertificationFileRepository $files,
        private readonly ProjectFileStorage $storage,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(SupplierCertificationFile $file): CommandResult
    {
        $supplier = $file->certification->supplier;

        DB::transaction(function () use ($supplier, $file): void {
            $this->files->delete($file);

            $this->audits->record($supplier, AuditEvent::CertificationsChanged, [], [
                'files_removed' => [$file->original_name],
            ]);
        });

        $this->storage->delete([$file->path]);

        return CommandResult::ok();
    }
}
