<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\TenderProductRepository;

/**
 * The one rule that refuses a product's deletion (ARCHITECTURE.md §9.14). It
 * sits beside the four commands that need it — delete, permanent delete and the
 * two bulk verbs — rather than in any one of them, so none of them can be
 * reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too, which is why it
 * is here and not a policy (§9.1).
 */
class ProductDeletionGuard
{
    public function __construct(private readonly TenderProductRepository $tenderProducts) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed (§9.14): a line on a project the actor cannot see blocks the delete just as hard.
     */
    public function blocker(Product $product): ?string
    {
        $count = $this->tenderProducts->countUsingProduct($product->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Used on one tender product. Remove it first.'
                .'|[2,*] Used on :count tender products. Remove them first.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
