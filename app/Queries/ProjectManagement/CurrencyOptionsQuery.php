<?php

namespace App\Queries\ProjectManagement;

use App\Repositories\Admin\CountryRepository;

/**
 * The currencies a project's currency combobox offers: the distinct currency
 * codes of the active countries (owner, 2026-12-22 — there is no currency
 * master), each shown as its code.
 */
class CurrencyOptionsQuery
{
    public function __construct(private readonly CountryRepository $countries) {}

    /**
     * @return list<string>
     */
    public function codes(): array
    {
        return $this->countries->activeCurrencyCodes();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function handle(): array
    {
        return array_map(
            fn (string $code): array => ['value' => $code, 'label' => $code],
            $this->codes(),
        );
    }
}
