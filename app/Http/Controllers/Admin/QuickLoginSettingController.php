<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\UpdateQuickLoginSettingCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Services\Admin\QuickLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Application Settings → Quick Login: the switch. The environment lock in
 * {@see QuickLoginService} applies whatever is saved here.
 */
class QuickLoginSettingController extends Controller
{
    use RespondsWithCommandResult;

    public function update(Request $request, UpdateQuickLoginSettingCommand $command): RedirectResponse
    {
        $enabled = (bool) $request->validate(['enabled' => ['required', 'boolean']])['enabled'];

        return $this->respond($command->handle($enabled), __('Quick login updated.'));
    }
}
