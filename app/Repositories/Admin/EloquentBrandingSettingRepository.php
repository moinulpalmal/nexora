<?php

namespace App\Repositories\Admin;

use App\Models\Admin\BrandingSetting;

/**
 * The `branding_settings` row over Eloquent.
 */
class EloquentBrandingSettingRepository implements BrandingSettingRepository
{
    public function singleton(): BrandingSetting
    {
        return BrandingSetting::query()->firstOrNew(['id' => BrandingSetting::SINGLETON_ID]);
    }

    public function current(): BrandingSetting
    {
        return BrandingSetting::current();
    }

    public function setImagePath(BrandingSetting $setting, string $column, ?string $path): void
    {
        $setting->fill([$column => $path])->save();
    }
}
