<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Repositories\Admin\BrandingSettingRepository;
use App\Services\Admin\BrandingService;

/**
 * Clear the logo or the favicon, so the built-in default shows again, and
 * delete the file behind it (ARCHITECTURE.md §9.6).
 */
class RemoveBrandingImageCommand
{
    public function __construct(
        private readonly BrandingSettingRepository $settings,
        private readonly BrandingService $branding,
    ) {}

    public function handle(string $image): CommandResult
    {
        $column = BrandingService::IMAGES[$image];
        $setting = $this->settings->current();
        $previous = $setting->{$column};

        if ($previous === null) {
            return CommandResult::ok($setting);
        }

        $this->settings->setImagePath($setting, $column, null);

        $this->branding->deleteFile($previous);
        $this->branding->forgetUrls();

        return CommandResult::ok($setting);
    }
}
