<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ClientData;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * Create a client in the given company — the actor's selected company, never a
 * value the browser sent (ARCHITECTURE.md §9.10).
 */
class CreateClientCommand
{
    public function __construct(private readonly ClientRepository $clients) {}

    public function handle(int $companyId, ClientData $data): CommandResult
    {
        return CommandResult::ok($this->clients->create($companyId, $data));
    }
}
