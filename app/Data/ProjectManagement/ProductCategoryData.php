<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a category write (ARCHITECTURE.md §7).
 *
 * The one seeded master kept per company (§9.14): every company starts with the STARTER set.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class ProductCategoryData
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $description = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{code: string, name: string, description?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
