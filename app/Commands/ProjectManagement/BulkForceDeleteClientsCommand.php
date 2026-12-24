<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteClientCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteClientsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ClientRepository $clients,
        private readonly ForceDeleteClientCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->clients->trashedByIds($ids),
            fn (Client $client): CommandResult => $this->forceDelete->handle($client),
            fn (Client $client): string => $client->code,
        );
    }
}
