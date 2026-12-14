<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a product write (ARCHITECTURE.md §7).
 *
 * Each product sits in one of its own company's categories, which that category's deletion guard then protects.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class ProductData
{
    public function __construct(
        public int $product_category_id,
        public string $code,
        public string $name,
        public ?string $description = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{product_category_id: int, code: string, name: string, description?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'product_category_id' => $this->product_category_id,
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
