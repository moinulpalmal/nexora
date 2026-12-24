<?php

namespace App\Queries\Admin;

use App\Repositories\Admin\UserRepository;

/**
 * Whether a username or email is still free, for the user form's live check.
 *
 * Deleted rows count as taken — the unique indexes include them (§9.6). This is
 * a convenience; the form requests are what enforce uniqueness.
 */
class UserAvailabilityQuery
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(string $field, string $value, ?int $ignoreId): bool
    {
        return ! $this->users->isFieldTaken($field, $value, $ignoreId);
    }
}
