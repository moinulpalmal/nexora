<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Bring a soft-deleted country back to Active. Nothing guards it: its values
 * stayed reserved while it was away, so there is nothing to clash with.
 */
class RestoreCountryCommand
{
    public function __construct(private readonly CountryRepository $countries) {}

    public function handle(Country $country): CommandResult
    {
        $this->countries->restore($country);

        return CommandResult::ok($country);
    }
}
