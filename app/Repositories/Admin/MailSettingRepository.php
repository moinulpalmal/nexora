<?php

namespace App\Repositories\Admin;

use App\Models\Admin\MailSetting;

/**
 * The one-row `mail_settings` table (ARCHITECTURE.md §7, §9.4).
 *
 * Only the **write** is here. Every read of the saved server goes through
 * `MailSetting::current()`, which the mailer, the login page and the settings
 * page all call without a container: a transport built on the first mail of a
 * process cannot wait for an injected repository.
 */
interface MailSettingRepository
{
    /**
     * The saved row, or a fresh unsaved one on the first visit.
     */
    public function singleton(): MailSetting;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(MailSetting $setting, array $attributes, ?string $password): void;
}
