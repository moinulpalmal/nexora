<?php

namespace App\Repositories\Admin;

use App\Models\Admin\MailSetting;

/**
 * The `mail_settings` row over Eloquent.
 */
class EloquentMailSettingRepository implements MailSettingRepository
{
    public function singleton(): MailSetting
    {
        return MailSetting::query()->firstOrNew(['id' => MailSetting::SINGLETON_ID]);
    }

    /**
     * The password is set apart from the rest, and only when it changed: the
     * column is encrypted, and writing the same value again would read as a
     * change to anyone watching the row.
     */
    public function save(MailSetting $setting, array $attributes, ?string $password): void
    {
        $setting->fill($attributes);

        if ($password !== null) {
            $setting->password = $password;
        }

        $setting->save();
    }
}
