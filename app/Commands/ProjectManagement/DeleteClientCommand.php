<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Soft delete a client: it moves to Deleted and keeps its values reserved.
 *
 * Refused while a project names it ({@see ClientDeletionGuard}).
 */
class DeleteClientCommand
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly ClientDeletionGuard $guard,
    ) {}

    public function handle(Client $client): CommandResult
    {
        $blocker = $this->guard->blocker($client);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->clients->delete($client);

        return CommandResult::ok($client);
    }
}
