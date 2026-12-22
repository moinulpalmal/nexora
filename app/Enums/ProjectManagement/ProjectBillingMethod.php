<?php

namespace App\Enums\ProjectManagement;

use App\Concerns\ProvidesOptions;
use App\Contracts\LabelledEnum;

/**
 * How a client project is billed (owner, 2026-12-22).
 *
 * Under **milestone billing** each milestone carries a fixed amount that is
 * billed when it is complete; under **time and materials** the approved hours
 * are billed at each member's per-project rate (`documentation/projects.md` §2).
 * Only the choice itself exists so far, on the project.
 *
 * Kebab-case values, readable in the database and the audit log.
 */
enum ProjectBillingMethod: string implements LabelledEnum
{
    use ProvidesOptions;

    /** A fixed amount per milestone, billed when the milestone is complete. */
    case Milestone = 'milestone';

    /** Approved hours multiplied by each member's billing rate. */
    case TimeAndMaterials = 'time-and-materials';

    public static function id(): string
    {
        return 'project-billing-method';
    }

    public function label(): string
    {
        return match ($this) {
            self::Milestone => __('Milestone billing'),
            self::TimeAndMaterials => __('Time and materials'),
        };
    }
}
