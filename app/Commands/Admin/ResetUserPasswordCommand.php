<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\User;
use App\Notifications\Admin\AccountChanged;
use App\Repositories\Admin\UserRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\Admin\UserCredentialMailer;

/**
 * Set another user's password (ARCHITECTURE.md §9.2).
 *
 * The `updated` row the save writes carries no values (`password` is excluded
 * from the trail), so the act itself is recorded as its own event. The user is
 * told in the bell, so a reset they did not ask for is visible. Like a new
 * account's, the password is temporary unless the actor set their own.
 */
class ResetUserPasswordCommand
{
    use NotifiesAccountChange;

    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
        private readonly AuditRecorder $audits,
        private readonly UserCredentialMailer $credentials,
    ) {}

    public function handle(User $user, string $password, bool $notify = false, ?User $actor = null): CommandResult
    {
        $refusal = $this->guards->refuseProtected($user);

        if ($refusal !== null) {
            return $refusal;
        }

        $this->users->setPassword($user, $password, mustChange: ! $this->guards->isActor($user));

        $this->audits->record($user, AuditEvent::PasswordReset);

        $this->notifyAccountChanged($user, new AccountChanged(
            __('Your password was reset'),
            __('An administrator set a new password for your account. If you did not expect this, contact them.'),
            'warning',
        ));

        $mailed = $notify && $actor !== null && $this->credentials->passwordReset($user, $password, $actor);

        return CommandResult::ok($user, $mailed
            ? (string) __('Password updated. The new password is being emailed to :address.', ['address' => $user->email])
            : null);
    }
}
