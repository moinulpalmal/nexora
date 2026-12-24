<?php

namespace App\Console\Commands;

use App\Models\ProjectManagement\TenderDocument;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Services\ProjectManagement\TenderDocumentNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The daily reminder for tender documents that still have no file (owner,
 * 2026-12-23), scheduled at 09:00 in `routes/console.php` — the application's
 * first scheduled task (ARCHITECTURE.md §9.7).
 *
 * A document is reminded about three days before its deadline, on the day, and
 * every day it is overdue — and only while it has no file and its project is
 * still Upcoming and not deleted (the repository's `awaitingFiles()` holds that).
 * Each reminder goes to the responsible member and to the project's manager,
 * through an employee with an active account ({@see TenderDocumentNotifier}).
 *
 * A console write: it changes no row, so there is nothing to audit.
 */
#[Signature('tender-documents:send-reminders')]
#[Description('Remind the people responsible for tender documents that still have no file.')]
class SendTenderDocumentReminders extends Command
{
    /** Days before the deadline at which the first reminder goes. */
    public const int LEAD_DAYS = 3;

    public function handle(TenderDocumentRepository $documents, TenderDocumentNotifier $notifier): int
    {
        $today = today();
        $sent = 0;

        $due = $documents->awaitingFiles($today->copy()->addDays(self::LEAD_DAYS)->toDateString());

        foreach ($due as $document) {
            /** @var TenderDocument $document */
            $days = (int) $today->diffInDays($document->upload_deadline, false);

            // Only the lead day, the day itself and every overdue day: the two
            // days in between stay quiet.
            if ($days > 0 && $days !== self::LEAD_DAYS) {
                continue;
            }

            $sent += $notifier->reminder($document, $days);
        }

        $this->components->info(sprintf('%d reminder%s sent.', $sent, $sent === 1 ? '' : 's'));

        return self::SUCCESS;
    }
}
