<?php

namespace App\Commands\Admin;

use App\Models\User;
use App\Notifications\Admin\AccountChanged;
use Throwable;

/**
 * Tell a user that an administrator changed their account (ARCHITECTURE.md
 * §9.7).
 *
 * **Best effort:** the change has already happened and must not be undone by a
 * notification problem (an unreachable Reverb, say), so a failure is reported
 * and swallowed.
 */
trait NotifiesAccountChange
{
    protected function notifyAccountChanged(User $user, AccountChanged $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
