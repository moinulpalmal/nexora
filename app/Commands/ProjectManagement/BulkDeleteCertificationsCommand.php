<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteCertificationCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteCertificationsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CertificationRepository $certifications,
        private readonly DeleteCertificationCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->certifications->activeByIds($ids),
            fn (Certification $certification): CommandResult => $this->delete->handle($certification),
            fn (Certification $certification): string => $certification->code,
        );
    }
}
