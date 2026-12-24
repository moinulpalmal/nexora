<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Soft delete a item: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteVerificationItemCommand
{
    public function __construct(
        private readonly VerificationItemRepository $verificationItems,
    ) {}

    public function handle(VerificationItem $item): CommandResult
    {
        $this->verificationItems->delete($item);

        return CommandResult::ok($item);
    }
}
