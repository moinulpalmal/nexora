<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteClientCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteClientsCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly ClientRepository $clients,
        private readonly DeleteClientCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->clients->activeByIds($ids),
            fn (Client $client): CommandResult => $this->delete->handle($client),
            fn (Client $client): string => $client->code,
        );
    }
}
