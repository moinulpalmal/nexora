<?php

namespace App\Services\Admin;

use App\Commands\Admin\SendMailSettingTestCommand;
use App\Commands\Admin\UpdateMailSettingCommand;
use App\Enums\Admin\MailEncryption;
use App\Enums\Admin\MailTransport;
use App\Exceptions\Admin\MailNotConfiguredException;
use App\Models\Admin\MailSetting;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * The mail server stored in the database, and the `database` mailer built
 * from it (registered in `AppServiceProvider::configureMailer()`).
 *
 * Read-only infrastructure (§7): saving the server is
 * {@see UpdateMailSettingCommand} and the test mail
 * {@see SendMailSettingTestCommand}; what is left here is the
 * mailer itself, which a command cannot own because the mail stack builds it.
 *
 * The mailer is built lazily, on the first mail sent in a process, and dropped
 * after every save — so a change applies to the next mail without a restart.
 * A long-running queue worker builds it once; `forgetMailer()` is what makes a
 * save reach it too.
 */
class MailSettingService
{
    /** The mailer name in `config/mail.php`. */
    public const string MAILER = 'database';

    /** Where "Log only" writes (`config/logging.php`). */
    public const string LOG_CHANNEL = 'mail';

    /**
     * The Symfony transport for the saved server — the `database` mailer's body.
     *
     * @throws MailNotConfiguredException when nothing usable is saved.
     */
    public function transport(MailManager $manager): TransportInterface
    {
        $setting = MailSetting::current();

        if (! $setting->isComplete()) {
            throw new MailNotConfiguredException;
        }

        if ($setting->hasUnreadablePassword()) {
            throw new MailNotConfiguredException(__('The saved mail password cannot be read: it was saved under a different APP_KEY. Enter it again on Admin → Application Settings → Mail Server.'));
        }

        config(['mail.from' => ['address' => $setting->from_address, 'name' => $setting->from_name]]);

        if ($setting->transport === MailTransport::Log) {
            return $manager->createSymfonyTransport(['transport' => 'log', 'channel' => self::LOG_CHANNEL]);
        }

        return $manager->createSymfonyTransport([
            'transport' => 'smtp',
            'scheme' => $setting->encryption === MailEncryption::Ssl ? 'smtps' : 'smtp',
            'host' => $setting->host,
            'port' => $setting->port,
            'username' => $setting->username,
            'password' => $setting->readablePassword(),
            'auto_tls' => $setting->encryption !== MailEncryption::None,
            'timeout' => config('mail.mailers.smtp.timeout'),
            'local_domain' => config('mail.mailers.smtp.local_domain'),
        ]);
    }

    /**
     * Whether mail is only written to the log, so a success message must not
     * claim anyone received it.
     */
    public function isLogOnly(): bool
    {
        return config('mail.default') === self::MAILER
            && MailSetting::current()->transport === MailTransport::Log;
    }

    public function forgetMailer(): void
    {
        Mail::purge(self::MAILER);
    }
}
