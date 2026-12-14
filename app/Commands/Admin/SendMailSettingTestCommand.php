<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Mail\Admin\MailSettingTestMail;
use App\Models\Admin\MailSetting;
use App\Models\User;
use App\Services\Admin\AuditRecorder;
use App\Services\Admin\MailSettingService;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Send the test mail to the actor, synchronously, and record the attempt
 * (ARCHITECTURE.md §9.4).
 *
 * Synchronously on purpose: the point is to find out whether the saved server
 * works, which a queued mail would hide. A failure is a **refusal carrying the
 * server's own words** — the actor is the person who can fix the settings, so
 * the message is worth showing — and an `error`, because no retry of this
 * screen lifts it.
 */
class SendMailSettingTestCommand
{
    public function __construct(
        private readonly MailSettingService $mail,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(User $actor): CommandResult
    {
        $this->mail->forgetMailer();

        try {
            Mail::to($actor->email)->send(new MailSettingTestMail($actor));
            $error = null;
        } catch (Throwable $exception) {
            report($exception);
            $error = $exception->getMessage();
        }

        $logged = $error === null && $this->mail->isLogOnly();

        $this->audits->record(MailSetting::current(), AuditEvent::MailTestSent, [], [
            'to' => $actor->email,
            'sent' => $error === null,
            'logged' => $logged,
            'error' => $error,
        ]);

        if ($error !== null) {
            return CommandResult::refused(
                (string) __('The test mail failed: :error', ['error' => $error]),
                CommandResult::ERROR,
            );
        }

        return CommandResult::ok(null, $logged
            ? (string) __('Test mail written to the log (Log only). Nobody received it.')
            : (string) __('Test mail sent to :email.', ['email' => $actor->email]));
    }
}
