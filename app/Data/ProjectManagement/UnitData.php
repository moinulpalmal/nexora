<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a unit write (ARCHITECTURE.md §7).
 *
 * What a quantity is counted in — group-wide (§9.10) and seeded (§9.14). Nothing references a unit yet, so there is no deletion guard.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class UnitData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $symbol,
        public int $decimal_places,
        public ?string $description = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{code: string, name: string, symbol?: string, decimal_places: int, description?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => $this->code,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'decimal_places' => $this->decimal_places,
            'description' => $this->description,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
