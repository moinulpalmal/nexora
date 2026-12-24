<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a item write (ARCHITECTURE.md §7).
 *
 * Company-scoped (§9.10), with no code — name, description and status only. What will use an item is still the owner's to name, so there is no deletion guard yet (§9.14).
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class VerificationItemData
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{name: string, description?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'name' => $this->name,
            'description' => $this->description,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
