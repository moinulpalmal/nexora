<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Soft delete a certification: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteCertificationCommand
{
    public function __construct(
        private readonly CertificationRepository $certifications,
    ) {}

    public function handle(Certification $certification): CommandResult
    {
        $this->certifications->delete($certification);

        return CommandResult::ok($certification);
    }
}
