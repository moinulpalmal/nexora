<?php

namespace App\Concerns;

use App\Commands\CommandResult;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Turns a {@see CommandResult} into the one answer every write gives: a toast
 * and `back()` (ARCHITECTURE.md §7, §8.8). A controller action is then the
 * command call and this one line.
 */
trait RespondsWithCommandResult
{
    /**
     * Flash the result and go back. `$onSuccess` is the screen's wording for a
     * write that happened; a refusal carries its own sentence from the command,
     * so none is passed here.
     */
    protected function respond(CommandResult $result, string $onSuccess): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => $result->type,
            'message' => $result->message ?? $onSuccess,
        ]);

        return back();
    }

    /**
     * Flash a bulk result: the count in `$doneMessage` (a `trans_choice`
     * string with `:count`), and, when a guard kept rows back, each reason
     * after it in one `warning`. A write that is not a delete names its
     * own lead (a translation key holding `:reasons`) and the replacements its
     * `$doneMessage` needs beyond `:count`.
     *
     * @param  array<string, string>  $replace
     */
    protected function respondToBulk(CommandResult $result, string $doneMessage, string $refusedLead = 'Not deleted — :reasons', array $replace = []): RedirectResponse
    {
        $message = trans_choice($doneMessage, $result->done, ['count' => $result->done, ...$replace]);

        if ($result->refused !== []) {
            $message .= ' '.__($refusedLead, ['reasons' => implode(' ', $result->refused)]);
        }

        Inertia::flash('toast', ['type' => $result->type, 'message' => $message]);

        return back();
    }

    /**
     * Refuse before any command runs — the actor must pick a company first
     * (§9.10). Same shape as a command's own refusal.
     */
    protected function refuse(string $message, string $type = CommandResult::WARNING): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
