<?php

namespace App\Commands\Admin;

use App\Models\Admin\Country;
use App\Repositories\ProjectManagement\SupplierRepository;

/**
 * The one rule that refuses a country's deletion (ARCHITECTURE.md §9.14). It
 * sits beside the four commands that need it — delete, permanent delete and the
 * two bulk verbs — rather than in any one of them, so none of them can be
 * reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too, which is why it
 * is here and not a policy (§9.1).
 */
class CountryDeletionGuard
{
    public function __construct(private readonly SupplierRepository $suppliers) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted suppliers included (§9.14):
     * a supplier in any company blocks it.
     */
    public function blocker(Country $country): ?string
    {
        $count = $this->suppliers->countInCountry($country->id);

        if ($count > 0) {
            return trans_choice(
                '{1} One supplier belongs to this country. Deactivate the country instead, or move that supplier to another country first.'
                .'|[2,*] :count suppliers belong to this country. Deactivate the country instead, or move them to another country first.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
