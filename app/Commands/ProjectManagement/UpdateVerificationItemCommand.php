<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\VerificationItemData;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Edit a item.
 */
class UpdateVerificationItemCommand
{
    public function __construct(private readonly VerificationItemRepository $verificationItems) {}

    public function handle(VerificationItem $item, VerificationItemData $data): CommandResult
    {
        $this->verificationItems->update($item, $data);

        return CommandResult::ok($item);
    }
}
