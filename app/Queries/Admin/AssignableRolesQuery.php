<?php

namespace App\Queries\Admin;

use App\Commands\Admin\UserGuards;
use App\Repositories\Admin\UserRepository;

/**
 * The role names the actor may hand out — `super-admin` only by a super admin,
 * matching {@see UserGuards::refuseRoles()}, which refuses revoking it by
 * anyone else.
 */
class AssignableRolesQuery
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserGuards $guards,
    ) {}

    /**
     * @return list<string>
     */
    public function handle(): array
    {
        return $this->users->assignableRoleNames($this->guards->actorIsSuperAdmin());
    }
}
