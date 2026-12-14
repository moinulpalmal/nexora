<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\RemoveBrandingImageCommand;
use App\Commands\Admin\UpdateBrandingImageCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandingUpdateRequest;
use App\Services\Admin\BrandingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Application Settings → Branding: the logo and the favicon. Each upload
 * replaces the stored image; removing one brings back the built-in default.
 */
class BrandingSettingController extends Controller
{
    use RespondsWithCommandResult;

    /**
     * Both images arrive on one form, so this is the one write action that
     * runs a command per field rather than once.
     */
    public function update(BrandingUpdateRequest $request, UpdateBrandingImageCommand $command): RedirectResponse
    {
        foreach (array_keys(BrandingService::IMAGES) as $image) {
            $file = $request->file($image);

            if ($file !== null && ! is_array($file)) {
                $command->handle($image, $file);
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branding saved. The browser tab icon updates on the next page load.')]);

        return back();
    }

    public function destroy(string $image, RemoveBrandingImageCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($image), $image === 'logo'
            ? __('Logo removed. The default mark is back.')
            : __('Favicon removed. The tab shows the logo, or the default icon.'));
    }
}
