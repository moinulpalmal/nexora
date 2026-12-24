<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Data\Admin\MailSettingData;
use App\Enums\Admin\AuditEvent;
use App\Repositories\Admin\MailSettingRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\Admin\MailSettingService;

/**
 * Save the mail server (Application Settings → Mail Server).
 *
 * A blank password keeps the stored one; a changed one is recorded as its own
 * event, with no values — the trail says *that* it changed, never to what.
 *
 * The built mailer is dropped afterwards, so the change reaches the next mail
 * without a restart; a long-running queue worker builds it once, and this is
 * what makes a save reach it too (ARCHITECTURE.md §9.4).
 */
class UpdateMailSettingCommand
{
    public function __construct(
        private readonly MailSettingRepository $settings,
        private readonly MailSettingService $mail,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(MailSettingData $data): CommandResult
    {
        $setting = $this->settings->singleton();

        // A password encrypted under another APP_KEY cannot be compared or kept.
        if ($setting->hasUnreadablePassword()) {
            $setting->setRawAttributes(['password' => null] + $setting->getAttributes(), true);
        }

        $passwordChanged = filled($data->password) && $data->password !== $setting->readablePassword();

        $this->settings->save($setting, $data->attributes(), $passwordChanged ? $data->password : null);

        if ($passwordChanged) {
            $this->audits->record($setting, AuditEvent::MailPasswordChanged);
        }

        $this->mail->forgetMailer();

        return CommandResult::ok($setting);
    }
}
