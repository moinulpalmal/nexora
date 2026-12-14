<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteVerificationItemCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteVerificationItemsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly VerificationItemRepository $verificationItems,
        private readonly ForceDeleteVerificationItemCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->verificationItems->trashedByIds($ids),
            fn (VerificationItem $item): CommandResult => $this->forceDelete->handle($item),
            fn (VerificationItem $item): string => $item->name,
        );
    }
}
