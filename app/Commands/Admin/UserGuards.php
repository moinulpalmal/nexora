<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\RecordStatus;
use App\Models\Admin\Role;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use Illuminate\Support\Facades\Auth;

/**
 * The self-protection rules every user write is bound by (ARCHITECTURE.md §9.1).
 *
 * They are guards and not gates on purpose: `Gate::before` lets a super admin
 * through any gate, and "not yourself" / "not the last active super admin" must
 * hold for them too. They sit beside the commands that need them, each command
 * asking for the one rule it is subject to, so no write can reach the
 * repository around them.
 *
 * Every refusal here is an `error`: no work the actor can do lifts these rules
 * (§8.8) — unlike a master table's "still in use", which is a `warning`.
 */
class UserGuards
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * Refused when the save would deactivate an account that must stay able to
     * sign in. Activating is never refused.
     */
    public function refuseStatus(User $user, RecordStatus $status): ?CommandResult
    {
        if ($status === RecordStatus::Active) {
            return null;
        }

        if ($this->isActor($user)) {
            return $this->refuse(__('You cannot deactivate your own account.'));
        }

        if ($this->users->isLastSuperAdmin($user)) {
            return $this->refuse(__('This is the last active super admin and cannot be deactivated.'));
        }

        return null;
    }

    /**
     * Refused for your own account, and for the last active super admin —
     * deleting either would lock somebody, or everybody, out.
     */
    public function refuseDelete(User $user): ?CommandResult
    {
        if ($this->isActor($user)) {
            return $this->refuse(__('You cannot delete your own account.'));
        }

        if ($this->users->isLastSuperAdmin($user)) {
            return $this->refuse(__('This is the last active super admin. Grant the role to someone else first.'));
        }

        return null;
    }

    /**
     * Nobody changes their own roles — widening your own access is a decision
     * for another administrator — and only a super admin may revoke the
     * super-admin role, never from the last active one.
     *
     * @param  list<string>  $roles  the roles the user would hold afterwards
     */
    public function refuseRoles(User $user, array $roles): ?CommandResult
    {
        if ($this->isActor($user)) {
            return $this->refuse(__('You cannot change your own roles. Ask another administrator.'));
        }

        $losesSuperAdmin = $user->hasRole(Role::SUPER_ADMIN) && ! in_array(Role::SUPER_ADMIN, $roles, true);

        if ($losesSuperAdmin && ! $this->actorIsSuperAdmin()) {
            return $this->refuse(__('Only a super admin may revoke the super-admin role.'));
        }

        if ($losesSuperAdmin && $this->users->isLastSuperAdmin($user)) {
            return $this->refuse(__('This is the last active super admin. Grant the role to someone else first.'));
        }

        return null;
    }

    /**
     * **Only a super admin may change a super admin's account** (owner,
     * 2026-12-26). Without this, anyone holding a user permission could set a
     * super admin's password, or change their email and reset it, and sign in
     * as them. Your own account is not caught by it, and a guest (the console,
     * the forgot-password flow) has no actor to refuse.
     */
    public function refuseProtected(User $user): ?CommandResult
    {
        if (! $user->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        $actor = Auth::user();

        if (! $actor instanceof User || $actor->getKey() === $user->getKey() || $actor->hasRole(Role::SUPER_ADMIN)) {
            return null;
        }

        return $this->refuse(__('Only a super admin may change a super admin\'s account.'));
    }

    /**
     * Nobody re-grants their own companies — the same rule as roles (§9.10).
     */
    public function refuseCompanies(User $user): ?CommandResult
    {
        if ($this->isActor($user)) {
            return $this->refuse(__('You cannot change your own companies. Ask another administrator.'));
        }

        return null;
    }

    /** {@see self::refuseProtected()}'s sentence, for `Hrm\EmployeeAccountGuard`. */
    public function protectedBlocker(User $user): ?string
    {
        return $this->refuseProtected($user)?->message;
    }

    /**
     * The sentence alone, for a caller that needs the reason without the
     * result — `Hrm\EmployeeAccountGuard`, which defers to this rule.
     */
    public function statusBlocker(User $user, RecordStatus $status): ?string
    {
        return $this->refuseStatus($user, $status)?->message;
    }

    public function isActor(User $user): bool
    {
        return Auth::id() === $user->getKey();
    }

    public function actorIsSuperAdmin(): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->hasRole(Role::SUPER_ADMIN);
    }

    private function refuse(string $message): CommandResult
    {
        return CommandResult::refused($message, CommandResult::ERROR);
    }
}
