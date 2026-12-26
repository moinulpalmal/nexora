<?php

declare(strict_types=1);

namespace App\Enums\ProjectManagement;

use App\Concerns\ProvidesOptions;
use App\Contracts\LabelledEnum;

/**
 * What one entry in a task's thread is (owner, 2026-12-26).
 *
 * A `comment` is ordinary conversation and may be deleted by its author or the
 * project's manager; `report`, `returned` and `extension` are the record of a
 * decision — the assignee's submission, the manager's reason for sending it
 * back, and the manager's reason for pushing the deadline later — and are
 * permanent, because the thread is itself the record (ARCHITECTURE.md §9.3:
 * ordinary comments are not audited on the project, so what cannot be deleted
 * has to be trustworthy on its own).
 */
enum ProjectTaskCommentKind: string implements LabelledEnum
{
    use ProvidesOptions;

    /** Ordinary conversation. Deletable by its author or the project's manager. */
    case Comment = 'comment';

    /** The assignee's (or, on their behalf, the manager's) statement that the work is done. */
    case Report = 'report';

    /** The manager's reason for sending a report back instead of accepting it. */
    case Returned = 'returned';

    /** The manager's reason for moving the deadline later. */
    case Extension = 'extension';

    public static function id(): string
    {
        return 'project-task-comment-kind';
    }

    /**
     * Whether this entry may ever be deleted — only ordinary conversation.
     */
    public function isDeletable(): bool
    {
        return $this === self::Comment;
    }

    public function label(): string
    {
        return match ($this) {
            self::Comment => __('Comment'),
            self::Report => __('Report'),
            self::Returned => __('Returned'),
            self::Extension => __('Deadline extended'),
        };
    }
}
