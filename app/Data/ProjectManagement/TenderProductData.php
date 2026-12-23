<?php

namespace App\Data\ProjectManagement;

/**
 * The validated input of one tender-product write (ARCHITECTURE.md §7).
 *
 * It carries no project and no company — the project is the route's, and the
 * row takes its company from it. `quantity` and `unit_price` are decimal
 * strings (never floats, so no precision is lost); `unit_price` is `null` while
 * no estimate is given.
 */
final readonly class TenderProductData
{
    public function __construct(
        public int $product_id,
        public int $unit_id,
        public string $quantity,
        public ?string $unit_price,
        public ?string $description,
        public ?string $delivery_timeline,
        public ?string $remarks,
    ) {}
}
