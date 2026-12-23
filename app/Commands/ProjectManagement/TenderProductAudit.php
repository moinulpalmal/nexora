<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\TenderProduct;

/**
 * How the project's history describes a tender product line, written once so
 * the create, update and delete commands record the same keys and the history
 * can show before and after side by side (ARCHITECTURE.md §9.3). The line's own
 * `product` and `unit` must be loaded.
 */
final class TenderProductAudit
{
    /**
     * @return array<string, mixed>
     */
    public static function snapshot(TenderProduct $line): array
    {
        return [
            'tender_product' => sprintf('%s (%s)', $line->product->name, $line->product->code),
            'unit' => $line->unit->symbol ?? $line->unit->code,
            'quantity' => $line->quantity,
            'unit_price' => $line->unit_price,
            'description' => $line->description,
            'delivery_timeline' => $line->delivery_timeline,
            'remarks' => $line->remarks,
        ];
    }
}
