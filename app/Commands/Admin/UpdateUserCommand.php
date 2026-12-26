<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\UserData;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AvatarStorage;
use Illuminate\Support\Facades\DB;

/**
 * Edit a user's details and avatar. Roles, companies and the password are each
 * their own command, because each is its own decision with its own permission.
 *
 * Refused when the save would deactivate an account that must stay able to sign
 * in ({@see UserGuards::refuseStatus()}).
 */
class UpdateUserCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
        private readonly AvatarStorage $avatars,
    ) {}

    public function handle(User $user, UserData $data): CommandResult
    {
        $refusal = $this->guards->refuseProtected($user) ?? $this->guards->refuseStatus($user, $data->status);

        if ($refusal !== null) {
            return $refusal;
        }

        DB::transaction(function () use ($user, $data): void {
            $this->users->update($user, $data);

            if ($data->avatar !== null) {
                $this->avatars->replace($user, $data->avatar);
            } elseif ($data->removeAvatar) {
                $this->avatars->remove($user);
            }
        });

        return CommandResult::ok($user);
    }
}
