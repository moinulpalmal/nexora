<?php

namespace App\Http\Resources\ProjectManagement;

use App\Models\ProjectManagement\TenderProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One tender product line as the Project Details page reads it (owner,
 * 2026-12-23): the product and unit named field by field, the quantity as a
 * decimal string with its trailing zeros trimmed, the estimated price and the
 * line's total as two-decimal strings — never floats, so no precision is lost.
 * A line with no price has no total.
 *
 * @mixin TenderProduct
 */
class TenderProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_code' => $this->product->code,
            'product_name' => $this->product->name,
            // The product's category, so the dialog's two-step picker opens on the
            // right category when the line is edited (owner, 2026-12-26). A deleted
            // or inactive category still names itself here.
            'product_category_id' => $this->product->product_category_id,
            'product_category_name' => $this->product->category->name,
            'unit_id' => $this->unit_id,
            'unit_symbol' => $this->unit->symbol ?? $this->unit->code,
            'unit_decimal_places' => $this->unit->decimal_places,
            'quantity' => $this->trimmedQuantity(),
            'unit_price' => $this->unit_price,
            'line_total' => $this->lineTotal(),
            'description' => $this->description,
            'delivery_timeline' => $this->delivery_timeline,
            'remarks' => $this->remarks,
        ];
    }

    private function trimmedQuantity(): string
    {
        $quantity = (string) $this->quantity;

        return str_contains($quantity, '.') ? rtrim(rtrim($quantity, '0'), '.') : $quantity;
    }
}
