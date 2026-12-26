<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Soft delete a certification: it moves to Deleted and keeps its values reserved.
 *
 * Refused while any supplier still holds it ({@see CertificationDeletionGuard}).
 */
class DeleteCertificationCommand
{
    public function __construct(
        private readonly CertificationRepository $certifications,
        private readonly CertificationDeletionGuard $guard,
    ) {}

    public function handle(Certification $certification): CommandResult
    {
        $blocker = $this->guard->blocker($certification);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->certifications->delete($certification);

        return CommandResult::ok($certification);
    }
}
