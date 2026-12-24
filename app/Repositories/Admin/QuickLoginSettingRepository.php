<?php

namespace App\Repositories\Admin;

use App\Models\Admin\QuickLoginSetting;

/**
 * The one-row `quick_login_settings` table (ARCHITECTURE.md §9.9). Write only,
 * as {@see MailSettingRepository}: the login page reads
 * `QuickLoginSetting::current()`.
 */
interface QuickLoginSettingRepository
{
    public function save(bool $enabled): QuickLoginSetting;
}
