<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Concerns\WritesRowByRow;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * Soft delete the ticked rows (Active tab), each through {@see DeleteCountryCommand} so every row
 * keeps its own guard and its own audit row (ARCHITECTURE.md §8.6).
 */
class BulkDeleteCountriesCommand
{
    use WritesRowByRow;

    public function __construct(
        private readonly CountryRepository $countries,
        private readonly DeleteCountryCommand $delete,
    ) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): CommandResult
    {
        return $this->eachRow(
            $this->countries->activeByIds($ids),
            fn (Country $country): CommandResult => $this->delete->handle($country),
            fn (Country $country): string => $country->iso2,
        );
    }
}
