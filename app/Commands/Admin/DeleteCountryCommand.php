<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Soft delete a country: it moves to Deleted and keeps its values reserved.
 *
 * Refused while any supplier still belongs to it ({@see CountryDeletionGuard}).
 */
class DeleteCountryCommand
{
    public function __construct(
        private readonly CountryRepository $countries,
        private readonly CountryDeletionGuard $guard,
    ) {}

    public function handle(Country $country): CommandResult
    {
        $blocker = $this->guard->blocker($country);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->countries->delete($country);

        return CommandResult::ok($country);
    }
}
