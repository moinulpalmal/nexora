<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Permanently delete the ticked rows (Deleted tab), each through {@see ForceDeleteCountryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkForceDeleteCountriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CountryRepository $countries,
        private readonly ForceDeleteCountryCommand $forceDelete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->countries->trashedByIds($ids),
            fn (Country $country): CommandResult => $this->forceDelete->handle($country),
            fn (Country $country): string => $country->iso2,
        );
    }
}
