<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/**
 * Bring a soft-deleted account back. Whether it can sign in is its status, not
 * its deletion (ARCHITECTURE.md §9.3.1).
 */
class RestoreUserCommand
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(User $user): CommandResult
    {
        $this->users->restore($user);

        return CommandResult::ok($user);
    }
}
