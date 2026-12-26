<?php

namespace App\Queries\Admin;

use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;

/**
 * The countries a combobox offers (ARCHITECTURE.md §8.5): the value, the
 * label, the ISO 3166-1 alpha-2 code as a hint, and the status so an inactive
 * row can be marked — as `ProjectManagement\SupplierCategoryOptionsQuery`.
 *
 * Inactive rows are included and marked rather than dropped, so a record that
 * already points at one still shows it; the dialog offers only active ones for
 * a new choice.
 */
class CountryOptionsQuery
{
    public function __construct(private readonly CountryRepository $countries) {}

    /**
     * @return list<array{value: int, label: string, hint: string, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->countries->allForOptions()
            ->map(fn (Country $country): array => [
                'value' => $country->id,
                'label' => $country->name,
                'hint' => $country->iso2,
                'status' => $country->status->value,
            ])
            ->all());
    }
}
