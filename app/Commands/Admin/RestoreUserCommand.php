<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/**
 * Bring a soft-deleted account back. Whether it can sign in is its status, not
 * its deletion (ARCHITECTURE.md §9.3.1). A super admin's account is a super
 * admin's to restore ({@see UserGuards::refuseProtected()}).
 */
class RestoreUserCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
    ) {}

    public function handle(User $user): CommandResult
    {
        $refusal = $this->guards->refuseProtected($user);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->users->restore($user);

        return CommandResult::ok($user);
    }
}
