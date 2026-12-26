<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A background read never uses up what was flashed for the next page.
 *
 * Laravel drops flash data — validation errors, the toast — at the end of the
 * next request, whichever that is. A page fetches things on the side (the
 * username check, the bell, record history, a picker's options, the websocket
 * handshake), and one landing between a form post and the redirect it answers
 * with swallowed the errors: the dialog closed as if it had saved. Inertia
 * visits are pages and are left alone (ARCHITECTURE.md §8.4).
 */
class KeepFlashForBackgroundRequests
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isBackground($request) && $request->hasSession()) {
            $request->session()->reflash();
        }

        return $next($request);
    }

    private function isBackground(Request $request): bool
    {
        if ($request->header('X-Inertia')) {
            return false;
        }

        return $request->ajax() || $request->expectsJson() || $request->is('broadcasting/auth');
    }
}
