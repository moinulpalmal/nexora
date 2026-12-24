<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\VerificationItemData;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Create a item in the given company — the actor's selected company, never a
 * value the browser sent (ARCHITECTURE.md §9.10).
 */
class CreateVerificationItemCommand
{
    public function __construct(private readonly VerificationItemRepository $verificationItems) {}

    public function handle(int $companyId, VerificationItemData $data): CommandResult
    {
        return CommandResult::ok($this->verificationItems->create($companyId, $data));
    }
}
