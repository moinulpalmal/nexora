<?php

namespace App\Data\Admin;

use App\Enums\RecordStatus;

/**
 * The validated input of a country write (ARCHITECTURE.md §7).
 *
 * Countries are group-wide (§9.10) and seeded with the ISO 3166-1 list (§9.14). Nothing references a country yet, so there is no deletion guard; the first table that gains a `country_id` adds one, with its `restrictOnDelete()` foreign key.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class CountryData
{
    public function __construct(
        public string $name,
        public string $iso2,
        public string $iso3,
        public ?string $numeric_code = null,
        public ?string $dial_code = null,
        public ?string $currency_code = null,
        public ?string $nationality = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{name: string, iso2: string, iso3: string, numeric_code?: string, dial_code?: string, currency_code?: string, nationality?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'name' => $this->name,
            'iso2' => $this->iso2,
            'iso3' => $this->iso3,
            'numeric_code' => $this->numeric_code,
            'dial_code' => $this->dial_code,
            'currency_code' => $this->currency_code,
            'nationality' => $this->nationality,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
