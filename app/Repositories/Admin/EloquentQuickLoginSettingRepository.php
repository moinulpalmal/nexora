<?php

namespace App\Repositories\Admin;

use App\Models\Admin\QuickLoginSetting;

/**
 * The `quick_login_settings` row over Eloquent.
 */
class EloquentQuickLoginSettingRepository implements QuickLoginSettingRepository
{
    public function save(bool $enabled): QuickLoginSetting
    {
        $setting = QuickLoginSetting::query()->firstOrNew(['id' => QuickLoginSetting::SINGLETON_ID]);

        $setting->fill(['enabled' => $enabled])->save();

        return $setting;
    }
}
