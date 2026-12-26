<?php

use App\Http\Middleware\KeepFlashForBackgroundRequests;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| A background read does not use up the next page's flash data
|--------------------------------------------------------------------------
|
| A form post answers with a redirect carrying its errors in the session, and
| Laravel drops them at the end of the *next* request. When that was the
| username check rather than the redirected page, the errors vanished and the
| dialog closed as if it had saved. The test client does not carry flash from
| one request to the next, so the middleware is driven on a session directly.
|
*/

/**
 * Whether what a form post flashed is still there after one more request.
 *
 * @param  array<string, string>  $headers
 */
function flashSurvives(string $url, array $headers, string $method = 'GET'): bool
{
    $session = app('session')->driver();
    $session->start();
    $session->flash('notice', 'flashed by the post');
    $session->save();

    $request = Request::create($url, $method);
    $request->headers->add($headers);
    $request->setLaravelSession($session);

    app(KeepFlashForBackgroundRequests::class)->handle($request, fn () => response('ok'));
    $session->save();

    return $session->has('notice');
}

test('a background request leaves the flash for the page that follows', function (string $url, array $headers, string $method) {
    expect(flashSurvives($url, $headers, $method))->toBeTrue();
})->with([
    'an XHR read' => ['/admin/users/availability', ['X-Requested-With' => 'XMLHttpRequest'], 'GET'],
    'a JSON request' => ['/notifications', ['Accept' => 'application/json'], 'GET'],
    'the websocket handshake' => ['/broadcasting/auth', [], 'POST'],
]);

test('a page visit uses the flash up as before', function (array $headers) {
    expect(flashSurvives('/admin/users', $headers))->toBeFalse();
})->with([
    'a full page load' => [[]],
    'an Inertia visit' => [['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest']],
]);

test('every web route goes through it', function () {
    expect(app(Kernel::class)->getMiddlewareGroups()['web'])->toContain(KeepFlashForBackgroundRequests::class);
});
