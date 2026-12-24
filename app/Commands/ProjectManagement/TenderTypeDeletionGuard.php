<?php

namespace App\Commands\ProjectManagement;

use App\Models\ProjectManagement\TenderType;
use App\Repositories\ProjectManagement\ProjectRepository;

/**
 * The one rule that refuses a tender type's deletion (ARCHITECTURE.md §9.14): a
 * project still names it. Tender types are group-wide, so the count spans every
 * company — which is why it is taken with every scope removed.
 *
 * It is a guard, not a gate: a super admin is bound by it too (§9.1).
 */
class TenderTypeDeletionGuard
{
    public function __construct(private readonly ProjectRepository $projects) {}

    /**
     * The sentence naming what still uses the row, or `null` when it may go.
     */
    public function blocker(TenderType $tenderType): ?string
    {
        $count = $this->projects->countForTenderType($tenderType->id);

        if ($count > 0) {
            return trans_choice(
                '{1} Used by one project. Move it to another tender type, or deactivate this one instead.'
                .'|[2,*] Used by :count projects. Move them to another tender type, or deactivate this one instead.',
                $count,
                ['count' => $count],
            );
        }

        return null;
    }
}
