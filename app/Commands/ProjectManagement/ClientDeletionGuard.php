<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\Client;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * The one rule that refuses a client's deletion (ARCHITECTURE.md §9.14): a
 * project still names it. It sits beside the four commands that need it —
 * delete, permanent delete and the two bulk verbs — so none of them can be
 * reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too (§9.1).
 */
class ClientDeletionGuard
{
    public function __construct(private readonly ProjectRepository $projects) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted projects included (§9.14).
     */
    public function blocker(Client $client): ?string
    {
        $count = $this->projects->countForClient($client->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Used by one project. Move it to another client, or deactivate this client instead.'
                .'|[2,*] Used by :count projects. Move them to another client, or deactivate this client instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
