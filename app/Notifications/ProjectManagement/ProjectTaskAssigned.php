<?php

declare(strict_types=1);

namespace App\Notifications\ProjectManagement;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a project task's assignee that it was assigned to them (owner,
 * 2026-12-26). Stored for the bell and pushed live; the payload is the bell's
 * generic `title`/`body`/`url`/`tone` shape, so the bell needs nothing for
 * this type (ARCHITECTURE.md §9.7).
 */
class ProjectTaskAssigned extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $url,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: string, tone: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'project_task_assigned',
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tone' => 'info',
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
