<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\VerificationItem;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteVerificationItemCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteVerificationItemsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly VerificationItemRepository $verificationItems,
        private readonly DeleteVerificationItemCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->verificationItems->activeByIds($ids),
            fn (VerificationItem $item): CommandResult => $this->delete->handle($item),
            fn (VerificationItem $item): string => $item->name,
        );
    }
}
