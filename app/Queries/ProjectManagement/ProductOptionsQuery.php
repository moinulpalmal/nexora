<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\TenderProductRepository;

/**
 * The products the tender product dialog's combobox offers (owner, 2026-12-23):
 * the value, the name, the code as a hint, the category's name and the status.
 * The selected company's active products, plus any inactive product a line of
 * this project already names, so editing that line still shows it (marked
 * inactive); the dialog offers only active ones for a new choice.
 */
class ProductOptionsQuery
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly TenderProductRepository $lines,
    ) {}

    /**
     * @return list<array{value: int, label: string, hint: string, category: string, status: string}>
     */
    public function handle(Project $project): array
    {
        $named = $this->lines->forProject($project)->pluck('product_id')->all();

        return array_values($this->products->allForOptions()
            ->filter(fn (Product $product): bool => $product->isActive() || in_array($product->id, $named, true))
            ->map(fn (Product $product): array => [
                'value' => $product->id,
                'label' => $product->name,
                'hint' => $product->code,
                'category' => $product->category->name,
                'status' => $product->status->value,
            ])
            ->all());
    }
}
