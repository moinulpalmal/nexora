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
 * Refused while anything still uses it ({@see ProductDeletionGuard}).
 */
class ForceDeleteProductCommand
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Product $product): CommandResult
    {
        $blocker = $this->guard->blocker($product);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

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
