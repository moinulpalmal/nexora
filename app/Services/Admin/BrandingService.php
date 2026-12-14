<?php

namespace App\Services\Admin;

use App\Commands\Admin\RemoveBrandingImageCommand;
use App\Commands\Admin\UpdateBrandingImageCommand;
use App\Models\Admin\BrandingSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The uploaded logo and favicon (Admin → Application Settings → Branding).
 *
 * Files go to the `public` disk under `branding/`, named by a fresh uuid, so a
 * replaced image gets a new URL and no browser keeps showing the old one. The
 * effective URLs are cached, because the favicon tag is on every page; every
 * write forgets the cache.
 *
 * Infrastructure (§7): it owns the disk and the cache, not the decision. The
 * writes are {@see UpdateBrandingImageCommand} and
 * {@see RemoveBrandingImageCommand}.
 */
class BrandingService
{
    public const string DISK = 'public';

    public const string DIRECTORY = 'branding';

    public const string CACHE_KEY = 'branding';

    /**
     * The images an administrator can set, and the column each is stored in.
     *
     * @var array<string, string>
     */
    public const array IMAGES = ['logo' => 'logo_path', 'favicon' => 'favicon_path'];

    /**
     * Put an uploaded image on the disk under a fresh uuid, and answer the
     * path to store. A new name every time is deliberate: a replaced image
     * gets a new URL, so no browser keeps showing the old one.
     */
    public function store(UploadedFile $file): ?string
    {
        $path = $file->storeAs(self::DIRECTORY, Str::uuid()->toString().'.'.$file->extension(), self::DISK);

        return $path ?: null;
    }

    /**
     * Delete the file an image column pointed at, if it pointed at one.
     */
    public function deleteFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Forget the cached URLs, which every write must: the favicon tag is on
     * every page, so the URLs are cached for ever until something changes.
     */
    public function forgetUrls(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * The URL of each uploaded image, or `null` for the built-in default. The
     * favicon falls back to the logo, so a logo alone also brands the tab.
     *
     * @return array{logo: string|null, favicon: string|null}
     */
    public function urls(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $setting = BrandingSetting::current();
            $logo = $this->url($setting->logo_path);

            return [
                'logo' => $logo,
                'favicon' => $this->url($setting->favicon_path) ?? $logo,
            ];
        });
    }

    /**
     * The `type` of a `<link rel="icon">` for an image URL.
     */
    public function mimeType(string $url): string
    {
        return match (Str::lower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION))) {
            'ico' => 'image/x-icon',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }

    private function url(?string $path): ?string
    {
        return $path === null ? null : Storage::disk(self::DISK)->url($path);
    }
}
