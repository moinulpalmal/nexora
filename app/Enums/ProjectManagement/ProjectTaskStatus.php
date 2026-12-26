<?php

declare(strict_types=1);

namespace App\Enums\ProjectManagement;

use App\Concerns\ProvidesOptions;
use App\Contracts\LabelledEnum;
use App\Models\ProjectManagement\TenderDocument;

/**
 * Where a project task stands between being assigned and being accepted
 * (owner, 2026-12-26).
 *
 * `pending` → the assignee submits a report → `submitted` → the manager
 * accepts it (`completed`) or returns it with a reason (`returned`, from
 * which the assignee submits again). Only `completed` clears the task from
 * `ProjectTaskGateGuard`'s count — a `returned` task is still open work, kept
 * distinct from `pending` so the list shows what was sent back rather than
 * what nobody has touched yet. Overdue is derived from the deadline, never
 * stored, as {@see TenderDocument::state()}.
 */
enum ProjectTaskStatus: string implements LabelledEnum
{
    use ProvidesOptions;

    /** Assigned; no report has been filed yet. */
    case Pending = 'pending';

    /** A report has been filed and awaits the manager's review. */
    case Submitted = 'submitted';

    /** The manager sent the report back with a reason; the assignee reports again. */
    case Returned = 'returned';

    /** The manager accepted the report. The only status that clears the stage gate. */
    case Completed = 'completed';

    public static function id(): string
    {
        return 'project-task-status';
    }

    /**
     * Whether this status still counts as open work for the stage gate and for
     * a member's deactivation transfer.
     */
    public function isOpen(): bool
    {
        return $this !== self::Completed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Submitted => __('Submitted'),
            self::Returned => __('Returned'),
            self::Completed => __('Completed'),
        };
    }
}
