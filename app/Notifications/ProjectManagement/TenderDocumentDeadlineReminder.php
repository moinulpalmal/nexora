<?php

namespace App\Notifications\ProjectManagement;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * The daily reminder that a tender document still has no file (owner,
 * 2026-12-23): three days before its deadline, on the day, then every day it is
 * overdue. `tone` is `warning` once the deadline is today or past.
 */
class TenderDocumentDeadlineReminder extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public string $url,
        public string $tone = 'warning',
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
            'kind' => 'tender_document_reminder',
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
