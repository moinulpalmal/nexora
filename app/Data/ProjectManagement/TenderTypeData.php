<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a tenderType write (ARCHITECTURE.md §7).
 *
 * How a project was procured — group-wide (§9.10). Nothing references a tender type yet, so there is no deletion guard (§9.14).
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class TenderTypeData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{code: string, name: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => $this->code,
            'name' => $this->name,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
