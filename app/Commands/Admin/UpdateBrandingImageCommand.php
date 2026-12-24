<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Repositories\Admin\BrandingSettingRepository;
use App\Services\Admin\BrandingService;
use Illuminate\Http\UploadedFile;

/**
 * Store an uploaded logo or favicon, replacing the one it supersedes
 * (ARCHITECTURE.md §9.6).
 *
 * The file is named by a fresh uuid, so a replaced image gets a new URL and no
 * browser keeps showing the old one, and the cached URLs are forgotten — both
 * through {@see BrandingService}, which owns the disk.
 *
 * Raster only: an SVG served from the `public` disk and opened directly would
 * run its scripts on our domain. The request rules enforce that.
 */
class UpdateBrandingImageCommand
{
    public function __construct(
        private readonly BrandingSettingRepository $settings,
        private readonly BrandingService $branding,
    ) {}

    public function handle(string $image, UploadedFile $file): CommandResult
    {
        $column = BrandingService::IMAGES[$image];
        $setting = $this->settings->singleton();
        $previous = $setting->{$column};

        $this->settings->setImagePath($setting, $column, $this->branding->store($file));

        $this->branding->deleteFile($previous);
        $this->branding->forgetUrls();

        return CommandResult::ok($setting);
    }
}
