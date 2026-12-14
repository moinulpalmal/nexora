<?php

namespace App\Commands\Admin;

use App\Enums\Admin\AuditEvent;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Give a user exactly these roles, and record the change by name.
 *
 * The pivot write fires no model event, and it is the most
 * escalation-sensitive change there is, so {@see AuditRecorder} writes the row
 * (ARCHITECTURE.md §9.3). Shared by {@see CreateUserCommand} and
 * {@see AssignUserRolesCommand}.
 */
class SyncUserRoles
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AuditRecorder $audits,
    ) {}

    /**
     * @param  list<string>  $roles
     * @return array{before: list<string>, after: list<string>}
     */
    public function handle(User $user, array $roles): array
    {
        $before = $this->users->roleNames($user);

        $this->users->syncRoles($user, $roles);

        $after = $this->users->roleNames($user);

        $this->audits->recordChange($user, AuditEvent::RolesChanged, ['roles' => $before], ['roles' => $after]);

        return ['before' => $before, 'after' => $after];
    }
}
