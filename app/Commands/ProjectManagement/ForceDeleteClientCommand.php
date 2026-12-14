<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a client for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteClientCommand
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Client $client): CommandResult
    {
        $this->audits->record($client, AuditEvent::ForceDeleted, [
            'code' => $client->code,
            'name' => $client->name,
            'address' => $client->address,
            'description' => $client->description,
            'contact_person' => $client->contact_person,
            'phone' => $client->phone,
            'email' => $client->email,
            'company_id' => $client->company_id,
        ]);

        $this->clients->forceDelete($client);

        return CommandResult::ok();
    }
}
