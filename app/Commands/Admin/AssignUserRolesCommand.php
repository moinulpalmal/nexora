<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\User;
use App\Notifications\Admin\AccountChanged;

/**
 * Replace a user's roles, and tell them when the set actually changed
 * (ARCHITECTURE.md §9.7).
 *
 * Refused for your own account, and when the actor may not revoke super-admin
 * or would revoke the last one ({@see UserGuards::refuseRoles()}).
 */
class AssignUserRolesCommand
{
    use NotifiesAccountChange;

    public function __construct(
        private readonly UserGuards $guards,
        private readonly SyncUserRoles $roles,
    ) {}

    /**
     * @param  list<string>  $roles
     */
    public function handle(User $user, array $roles): CommandResult
    {
        $refusal = $this->guards->refuseRoles($user, $roles);

        if ($refusal !== null) {
            return $refusal;
        }

        ['before' => $before, 'after' => $after] = $this->roles->handle($user, $roles);

        if ($before === $after) {
            return CommandResult::ok($user);
        }

        $this->notifyAccountChanged($user, new AccountChanged(
            __('Your roles were changed'),
            $after === []
                ? __('An administrator removed all your roles.')
                : __('You now hold: :roles.', ['roles' => implode(', ', $after)]),
        ));

        return CommandResult::ok($user);
    }
}
