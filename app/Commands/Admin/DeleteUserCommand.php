<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/**
 * Soft delete: the account stays, signs in no more, and can be restored. Its
 * username and email stay reserved — the unique indexes include deleted rows
 * (ARCHITECTURE.md §9.6).
 *
 * Refused for your own account and for the last active super admin
 * ({@see UserGuards::refuseDelete()}).
 */
class DeleteUserCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
    ) {}

    public function handle(User $user): CommandResult
    {
        $refusal = $this->guards->refuseProtected($user) ?? $this->guards->refuseDelete($user);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->users->delete($user);

        return CommandResult::ok($user);
    }
}
