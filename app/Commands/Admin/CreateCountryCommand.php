<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\CountryData;
use App\Repositories\Admin\CountryRepository;

/**
 * Create a country. The table is group-wide, so no company is stamped
 * (ARCHITECTURE.md §9.10).
 */
class CreateCountryCommand
{
    public function __construct(private readonly CountryRepository $countries) {}

    public function handle(CountryData $data): CommandResult
    {
        return CommandResult::ok($this->countries->create($data));
    }
}
