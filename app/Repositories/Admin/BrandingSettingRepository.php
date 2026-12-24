<?php

namespace App\Repositories\Admin;

use App\Models\Admin\BrandingSetting;

/**
 * The one-row `branding_settings` table (ARCHITECTURE.md §9.6). Write only, as
 * {@see MailSettingRepository}: the root template and the shared props read
 * `BrandingService::urls()`, which is cached because the favicon tag is on
 * every page.
 */
interface BrandingSettingRepository
{
    public function singleton(): BrandingSetting;

    public function current(): BrandingSetting;

    /**
     * Point one image column at a stored file, or at nothing.
     */
    public function setImagePath(BrandingSetting $setting, string $column, ?string $path): void;
}
