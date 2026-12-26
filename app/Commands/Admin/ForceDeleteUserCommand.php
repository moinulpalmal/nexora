<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\Admin\AvatarStorage;

/**
 * Delete for good, recording who the user was first — afterwards there is no
 * row left for the trail to point at by anything but its id (ARCHITECTURE.md
 * §9.3). The avatar file goes with it.
 *
 * Refused for your own account and for the last active super admin
 * ({@see UserGuards::refuseDelete()}).
 */
class ForceDeleteUserCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
        private readonly AuditRecorder $audits,
        private readonly AvatarStorage $avatars,
    ) {}

    public function handle(User $user): CommandResult
    {
        $refusal = $this->guards->refuseProtected($user) ?? $this->guards->refuseDelete($user);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->audits->record($user, AuditEvent::ForceDeleted, [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => $this->users->roleNames($user),
        ]);

        $path = $user->avatar_path;

        $this->users->forceDelete($user);

        $this->avatars->deleteFile($path);

        return CommandResult::ok();
    }
}
