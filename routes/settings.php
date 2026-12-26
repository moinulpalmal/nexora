<?php

use App\Http\Controllers\Settings\AppearanceController;
use App\Http\Controllers\Settings\CompanySelectionController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SidebarWidthController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

/*
| The signed-in user's own account. No permission gate: everyone may manage
| their own profile, password and theme. There is no self-delete — accounts are
| retired by administrators.
*/
/*
| `auth.session` here as on the modules: it is what stores the new password's
| hash in this session after a change. Without it the next module page sees a
| stale hash and signs the user out.
*/
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
    Route::patch('settings/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

    // The width the user dragged the sidebar to (ARCHITECTURE.md §8.3).
    Route::patch('settings/sidebar-width', [SidebarWidthController::class, 'update'])->name('sidebar-width.update');

    // The header's company switcher (ARCHITECTURE.md §9.10).
    Route::put('settings/company', [CompanySelectionController::class, 'update'])->name('company-selection.update');
});
