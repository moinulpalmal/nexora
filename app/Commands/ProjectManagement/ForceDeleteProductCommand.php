<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a product for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Nothing references the table yet, so there is no deletion guard (§9.14).
 */
class ForceDeleteProductCommand
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Product $product): CommandResult
    {
        $this->audits->record($product, AuditEvent::ForceDeleted, [
            'code' => $product->code,
            'name' => $product->name,
            'description' => $product->description,
            'company_id' => $product->company_id,
        ]);

        $this->products->forceDelete($product);

        return CommandResult::ok();
    }
}
