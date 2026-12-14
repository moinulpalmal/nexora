<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Bring a soft-deleted client back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreClientCommand
{
    public function __construct(private readonly ClientRepository $clients) {}

    public function handle(Client $client): CommandResult
    {
        $this->clients->restore($client);

        return CommandResult::ok($client);
    }
}
