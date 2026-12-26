<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;

/**
 * The one rule that refuses a certification's deletion (ARCHITECTURE.md
 * §9.14). It sits beside the four commands that need it — delete, permanent
 * delete and the two bulk verbs — rather than in any one of them, so none of
 * them can be reached without it and the sentence is written once.
 *
 * It is a guard, not a gate: a super admin is bound by it too, which is why it
 * is here and not a policy (§9.1).
 */
class CertificationDeletionGuard
{
    public function __construct(private readonly SupplierCertificationRepository $supplierCertifications) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     *
     * Counted with every scope removed and deleted rows included (§9.14): a
     * supplier in any company holding the certification blocks it.
     */
    public function blocker(Certification $certification): ?string
    {
        $count = $this->supplierCertifications->countForCertification($certification->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Held by one supplier. Remove it from that supplier, or deactivate this one instead.'
                .'|[2,*] Held by :count suppliers. Remove it from them, or deactivate this one instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
