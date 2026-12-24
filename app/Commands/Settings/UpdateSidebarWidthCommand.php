<?php

namespace App\Commands\Settings;

use App\Commands\CommandResult;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/**
 * The signed-in user resizing their own sidebar (ARCHITECTURE.md §8.3).
 *
 * One column of the actor's own row, so there is no guard and no transaction.
 * It is written through the repository like any other change, which is what
 * records it in the audit trail — the same treatment the theme gets.
 */
class UpdateSidebarWidthCommand
{
    public function __construct(
        private readonly UserRepository $users,
    ) {}

    public function handle(User $user, int $width): CommandResult
    {
        $this->users->updateDetails($user, ['sidebar_width' => $width]);

        return CommandResult::ok($user);
    }
}
