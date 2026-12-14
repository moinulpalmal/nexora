<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Soft delete a client: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteClientCommand
{
    public function __construct(
        private readonly ClientRepository $clients,
    ) {}

    public function handle(Client $client): CommandResult
    {
        $this->clients->delete($client);

        return CommandResult::ok($client);
    }
}
