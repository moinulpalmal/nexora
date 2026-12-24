<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\SendMailSettingTestCommand;
use App\Commands\Admin\UpdateMailSettingCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MailSettingRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Application Settings → Mail Server: save the server, send a test mail.
 *
 * The test's wording is the command's, both ways: only it knows whether the
 * mail went to a server or to the log, and what the server said when it
 * refused (ARCHITECTURE.md §9.4).
 */
class MailSettingController extends Controller
{
    use RespondsWithCommandResult;

    public function update(MailSettingRequest $request, UpdateMailSettingCommand $command): RedirectResponse
    {
        return $this->respond(
            $command->handle($request->toData()),
            __('Mail settings saved. The next mail goes out with them.'),
        );
    }

    public function test(Request $request, SendMailSettingTestCommand $command): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->respond($command->handle($actor), __('Test mail sent.'));
    }
}
