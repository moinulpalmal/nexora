<?php

namespace App\Http\Controllers\Settings;

use App\Commands\Settings\UpdateProfileCommand;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/profile');
    }

    /**
     * Update the user's profile information.
     *
     * The page is its own destination, so this one answers `to_route()` rather
     * than the usual `back()`.
     */
    public function update(ProfileUpdateRequest $request, UpdateProfileCommand $command): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $command->handle($user, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }
}
