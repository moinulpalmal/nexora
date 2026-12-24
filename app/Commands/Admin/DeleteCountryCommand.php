<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Soft delete a country: it moves to Deleted and keeps its values reserved.
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class DeleteCountryCommand
{
    public function __construct(
        private readonly CountryRepository $countries,
    ) {}

    public function handle(Country $country): CommandResult
    {
        $this->countries->delete($country);

        return CommandResult::ok($country);
    }
}
