<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ClientRepository;

/**
 * The clients a combobox offers (ARCHITECTURE.md §8.5): the value, the label,
 * the code as a hint, and the status so an inactive row can be marked.
 *
 * Inactive rows are included and marked rather than dropped, so a project that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class ClientOptionsQuery
{
    public function __construct(private readonly ClientRepository $clients) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->clients->allForOptions()
            ->map(fn (Client $client): array => [
                'value' => $client->id,
                'label' => $client->name,
                'hint' => $client->code,
                'status' => $client->status->value,
            ])
            ->all());
    }
}
