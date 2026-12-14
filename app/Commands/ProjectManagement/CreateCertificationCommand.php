<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\CertificationData;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Create a certification. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateCertificationCommand
{
    public function __construct(private readonly CertificationRepository $certifications) {}

    public function handle(CertificationData $data): CommandResult
    {
        return CommandResult::ok($this->certifications->create($data));
    }
}
