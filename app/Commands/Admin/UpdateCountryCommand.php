<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\CountryData;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Edit a country.
 */
class UpdateCountryCommand
{
    public function __construct(private readonly CountryRepository $countries) {}

    public function handle(Country $country, CountryData $data): CommandResult
    {
        $this->countries->update($country, $data);

        return CommandResult::ok($country);
    }
}
