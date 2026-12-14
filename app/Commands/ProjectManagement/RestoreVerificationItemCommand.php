<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Bring a soft-deleted item back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreVerificationItemCommand
{
    public function __construct(private readonly VerificationItemRepository $verificationItems) {}

    public function handle(VerificationItem $item): CommandResult
    {
        $this->verificationItems->restore($item);

        return CommandResult::ok($item);
    }
}
