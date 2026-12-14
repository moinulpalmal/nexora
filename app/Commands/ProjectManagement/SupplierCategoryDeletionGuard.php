<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\SupplierCategory;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * The one rule that refuses a category's deletion (ARCHITECTURE.md §9.14). It
 * sits beside the four commands that need it — delete, permanent delete and the
 * two bulk verbs — rather than in any one of them, so none of them can be
 * reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too, which is why it
 * is here and not a policy (§9.1).
 */
class SupplierCategoryDeletionGuard
{
    public function __construct(private readonly SupplierRepository $suppliers) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted suppliers included (§9.14): the category is group-wide, so a supplier in any company blocks it.
     */
    public function blocker(SupplierCategory $category): ?string
    {
        $count = $this->suppliers->countInCategory($category->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Used by one supplier. Move it to another category, or deactivate this one instead.'
                .'|[2,*] Used by :count suppliers. Move them to another category, or deactivate this one instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
