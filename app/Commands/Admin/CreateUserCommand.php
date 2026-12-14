<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\UserData;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AvatarStorage;
use App\Services\Admin\UserCredentialMailer;
use Illuminate\Support\Facades\DB;

/**
 * Create a user, assign their roles and store their avatar, in one transaction.
 *
 * The password is someone else's choice, so it is temporary: the user is kept
 * on Settings → Security until they set their own (ARCHITECTURE.md §9.2; owner,
 * 2026-10-29).
 *
 * The welcome mail goes **after** the transaction, so a rolled-back save never
 * emails a password that does not work. When it is sent, the result carries the
 * sentence naming the address, because that is the only part of the screen's
 * wording the command knows.
 */
class CreateUserCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly SyncUserRoles $roles,
        private readonly AvatarStorage $avatars,
        private readonly UserCredentialMailer $credentials,
    ) {}

    public function handle(UserData $data): CommandResult
    {
        $password = $data->password ?? '';

        $user = DB::transaction(function () use ($data, $password): User {
            $user = $this->users->create($data, $password);

            $this->roles->handle($user, $data->roles);

            if ($data->avatar !== null) {
                $this->avatars->replace($user, $data->avatar);
            }

            return $user;
        });

        $mailed = $data->notify && $this->credentials->welcome($user, $password);

        return CommandResult::ok($user, $mailed
            ? (string) __('User created. Their sign-in details are being emailed to :address.', ['address' => $user->email])
            : null);
    }
}
