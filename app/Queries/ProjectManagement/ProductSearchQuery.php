<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * The products the tender product dialog's combobox offers once a category is
 * chosen (owner, 2026-12-26): the value, the name and the code as a hint.
 *
 * Read over the wire rather than shipped with the page — this is the first call
 * site of `Combobox`'s `searchUrl` (ARCHITECTURE.md §8.5), so the page no longer
 * carries the whole catalogue. Every row is an active product of the chosen
 * category, so neither the category's name nor a status travels with it; an
 * inactive product an existing line names is seeded by the dialog from the line
 * itself.
 */
class ProductSearchQuery
{
    /** How many rows a search may return — well past what a menu can show. */
    public const int LIMIT = 50;

    public function __construct(private readonly ProductRepository $products) {}

    /**
     * @return list<array{value: int, label: string, hint: string}>
     */
    public function handle(int $categoryId, string $query): array
    {
        return array_values($this->products->searchInCategory($categoryId, $query, self::LIMIT)
            ->map(fn (Product $product): array => [
                'value' => $product->id,
                'label' => $product->name,
                'hint' => $product->code,
            ])
            ->all());
    }
}
