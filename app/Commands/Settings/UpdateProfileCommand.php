<?php

namespace App\Commands\Settings;

use App\Commands\CommandResult;
use App\Data\Settings\ProfileData;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AvatarStorage;
use Illuminate\Support\Facades\DB;

/**
 * The signed-in user editing their own account (Settings → Profile).
 *
 * The photo is stored and replaced exactly as on the admin screen, through the
 * same {@see AvatarStorage}. The update is audited like any other — the actor
 * is the user — which is what records an email or username change. There is no
 * self-delete: accounts are retired by administrators.
 *
 * No guard: everything this writes is the user's own to change, and the
 * request already asks for the current password before the username or email
 * moves.
 */
class UpdateProfileCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AvatarStorage $avatars,
    ) {}

    public function handle(User $user, ProfileData $data): CommandResult
    {
        DB::transaction(function () use ($user, $data): void {
            $this->users->updateDetails($user, $data->attributes());

            if ($data->avatar !== null) {
                $this->avatars->replace($user, $data->avatar);
            } elseif ($data->removeAvatar) {
                $this->avatars->remove($user);
            }
        });

        return CommandResult::ok($user);
    }
}
