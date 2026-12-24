<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Bring a soft-deleted certification back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreCertificationCommand
{
    public function __construct(private readonly CertificationRepository $certifications) {}

    public function handle(Certification $certification): CommandResult
    {
        $this->certifications->restore($certification);

        return CommandResult::ok($certification);
    }
}
