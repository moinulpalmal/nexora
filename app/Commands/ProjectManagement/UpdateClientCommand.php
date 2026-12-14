<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ClientData;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Edit a client.
 */
class UpdateClientCommand
{
    public function __construct(private readonly ClientRepository $clients) {}

    public function handle(Client $client, ClientData $data): CommandResult
    {
        $this->clients->update($client, $data);

        return CommandResult::ok($client);
    }
}
