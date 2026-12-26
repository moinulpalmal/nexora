<?php

declare(strict_types=1);

namespace App\Notifications\ProjectManagement;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a project task's assignee that their report was accepted or returned
 * (owner, 2026-12-26). `tone` is `success` once accepted, `warning` once
 * returned.
 */
class ProjectTaskReviewed extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $tone,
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
            'kind' => 'project_task_reviewed',
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tone' => $this->tone,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}
