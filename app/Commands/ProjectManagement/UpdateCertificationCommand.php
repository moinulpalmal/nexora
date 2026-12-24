<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\CertificationData;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Edit a certification.
 */
class UpdateCertificationCommand
{
    public function __construct(private readonly CertificationRepository $certifications) {}

    public function handle(Certification $certification, CertificationData $data): CommandResult
    {
        $this->certifications->update($certification, $data);

        return CommandResult::ok($certification);
    }
}
