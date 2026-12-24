<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Repositories\Admin\QuickLoginSettingRepository;
use App\Services\Admin\QuickLoginService;

/**
 * Switch the login page's one-click buttons on or off (ARCHITECTURE.md §9.9).
 *
 * The switch is only one of the two locks: `local` or `testing` is the other,
 * and {@see QuickLoginService} applies it whatever is saved here — so this
 * command refuses nothing, and production simply never renders the buttons.
 */
class UpdateQuickLoginSettingCommand
{
    public function __construct(private readonly QuickLoginSettingRepository $settings) {}

    public function handle(bool $enabled): CommandResult
    {
        $setting = $this->settings->save($enabled);

        return CommandResult::ok($setting, $enabled
            ? (string) __('Quick login switched on. The buttons appear on the login page in local and testing only.')
            : (string) __('Quick login switched off.'));
    }
}
