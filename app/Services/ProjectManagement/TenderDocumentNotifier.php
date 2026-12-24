<?php

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;
use App\Models\User;
use App\Notifications\ProjectManagement\TenderDocumentAssigned;
use App\Notifications\ProjectManagement\TenderDocumentDeadlineReminder;
use Throwable;

/**
 * Who hears about a tender document, and how (owner, 2026-12-23): the person
 * responsible for it and the project's manager — each only through an employee
 * who has an active sign-in account (ARCHITECTURE.md §9.7). Best effort: a
 * failed push is reported and never undoes the write that caused it.
 */
class TenderDocumentNotifier
{
    /**
     * Tell the responsible person and the manager that the document was
     * assigned, except whoever made the change.
     */
    public function assigned(TenderDocument $document, ?User $actor): void
    {
        $project = $document->project;
        $who = $document->member?->employee?->name;

        foreach ($this->recipients($document) as $user) {
            if ($actor !== null && $user->is($actor)) {
                continue;
            }

            $this->send($user, new TenderDocumentAssigned(
                __('Tender document assigned'),
                __(':document on :project is the responsibility of :who. Upload deadline: :deadline.', [
                    'document' => $document->name,
                    'project' => $project->code,
                    'who' => $who ?? __('nobody'),
                    'deadline' => $document->upload_deadline->format('Y-m-d'),
                ]),
                $this->url($document),
            ));
        }
    }

    /**
     * The reminder for a document with no file yet, `$days` days before its
     * deadline (zero on the day, negative once overdue).
     */
    public function reminder(TenderDocument $document, int $days): int
    {
        $project = $document->project;
        $when = match (true) {
            $days > 0 => __('is due in :days days', ['days' => $days]),
            $days === 0 => __('is due today'),
            default => __('is overdue by :days days', ['days' => abs($days)]),
        };

        $sent = 0;

        foreach ($this->recipients($document) as $user) {
            $this->send($user, new TenderDocumentDeadlineReminder(
                __('Tender document reminder'),
                __(':document on :project :when and has no file yet.', [
                    'document' => $document->name,
                    'project' => $project->code,
                    'when' => $when,
                ]),
                $this->url($document),
                $days > 0 ? 'info' : 'warning',
            ));

            $sent++;
        }

        return $sent;
    }

    /**
     * The responsible person's account and the manager's, each once, when it is
     * active and not deleted.
     *
     * @return list<User>
     */
    private function recipients(TenderDocument $document): array
    {
        $users = [
            $document->member?->employee->user,
            $document->project->manager->user,
        ];

        $recipients = [];

        foreach ($users as $user) {
            if ($user instanceof User && $user->isActive() && ! $user->trashed()) {
                $recipients[$user->id] = $user;
            }
        }

        return array_values($recipients);
    }

    private function url(TenderDocument $document): string
    {
        $project = $document->project;

        return route("projects.management.{$project->stage->value}.show", ['project' => $project, 'tab' => 'documents'], absolute: false);
    }

    private function send(User $user, TenderDocumentAssigned|TenderDocumentDeadlineReminder $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
