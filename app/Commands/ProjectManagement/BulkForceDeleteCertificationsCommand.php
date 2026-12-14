<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteCertificationCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteCertificationsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CertificationRepository $certifications,
        private readonly ForceDeleteCertificationCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->certifications->trashedByIds($ids),
            fn (Certification $certification): CommandResult => $this->forceDelete->handle($certification),
            fn (Certification $certification): string => $certification->code,
        );
    }
}
