<?php

use App\Models\Admin\Permission;
use App\Models\Admin\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Cached bootstrap artifacts are removed before anything boots
|--------------------------------------------------------------------------
|
| A cached config makes every `<env>` entry in `phpunit.xml` inert, because
| `LoadConfiguration` never reads the environment when the cache exists. The
| sqlite `:memory:` connection then silently becomes the MySQL development
| database, and `RefreshDatabase` drops every table in it. The same cache bakes
| `app.env => local`, so non-GET requests fail with 419. The route cache goes for
| the same reason: cached routes hide newly added ones from the suite.
|
| A cached config is invalid for a test run by definition, so it is deleted rather
| than refused. `TestCase::createApplication()` is the backstop.
|
*/

$cachedArtifacts = [
    'config' => $_ENV['APP_CONFIG_CACHE'] ?? __DIR__.'/../bootstrap/cache/config.php',
    'route' => __DIR__.'/../bootstrap/cache/routes-v7.php',
];

foreach ($cachedArtifacts as $kind => $cachedPath) {
    if (! is_file($cachedPath)) {
        continue;
    }

    unlink($cachedPath);

    // STDERR, so the notice never lands in `--compact`'s JSON on stdout.
    fwrite(STDERR, sprintf(
        '[tests] Removed a cached %s file (%s). It would have made phpunit.xml inert.%s',
        $kind,
        basename($cachedPath),
        PHP_EOL,
    ));
}

/*
|--------------------------------------------------------------------------
| A stale Vite hot file is removed before anything boots
|--------------------------------------------------------------------------
|
| `composer dev` writes `public/hot`, and while it exists every page loads its
| scripts from that Vite dev server instead of `public/build`. When the dev
| server stops, the file stays behind, so every browser test then renders a blank
| page and times out (found 2026-12-23: twenty unrelated browser tests failed).
|
| The file is deleted only when nothing answers at the address it names, so a
| dev server that is really running keeps working. A feature test never opens
| that address, so removing it changes nothing for them.
|
*/

$viteHotFile = __DIR__.'/../public/hot';

if (is_file($viteHotFile)) {
    $viteHot = parse_url(trim((string) file_get_contents($viteHotFile)));
    $viteHost = trim((string) ($viteHot['host'] ?? ''), '[]');
    $viteSocket = $viteHost === '' ? false : @fsockopen($viteHost, (int) ($viteHot['port'] ?? 80), $errorCode, $errorMessage, 1);

    if ($viteSocket === false) {
        unlink($viteHotFile);

        // STDERR, so the notice never lands in `--compact`'s JSON on stdout.
        fwrite(STDERR, '[tests] Removed a stale public/hot file: its Vite dev server is not running.'.PHP_EOL);
    } else {
        fclose($viteSocket);
    }
}

unset($viteHotFile, $viteHot, $viteHost, $viteSocket, $errorCode, $errorMessage);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

// Browser tests share the Feature binding; only the connection differs, and
// `phpunit.browser.xml` supplies that.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions())
    // A closure, not `fakeBreachedPasswordLookup(...)`: Pest rebinds each
    // `beforeEach` to the test case, and a first-class callable made from a
    // global function has no scope to rebind.
    ->beforeEach(function () {
        fakeBreachedPasswordLookup();
    })
    ->in('Feature', 'Browser');

// Command unit tests get the application (a guard's refusal is a translated
// sentence) but no database: every repository they talk to is a double, so a
// command that reached for Eloquent fails the test instead of passing quietly.
pest()->extend(TestCase::class)->in('Unit/Commands');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A user holding exactly the given permissions, directly rather than via a role.
 *
 * The permissions are created on the fly, so a test names the abilities it
 * needs without depending on the seeded catalogue.
 */
function userWithPermissions(string ...$permissions): User
{
    $user = User::factory()->create();

    $user->givePermissionTo(array_map(
        fn (string $name): Permission => Permission::findOrCreate($name, 'web'),
        $permissions,
    ));

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

/**
 * A user holding the super-admin role, which bypasses every permission check.
 */
function superAdmin(): User
{
    $user = User::factory()->create();

    $user->assignRole(Role::findOrCreate(Role::SUPER_ADMIN, 'web'));

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

/**
 * Write an `.xlsx` from `[tabName => rows]` and return its path. An empty row
 * list is a tab with nothing on it at all.
 *
 * Import tests build their workbooks here rather than committing binary
 * fixtures, so the sheet a test proves is stated next to the assertion about it.
 *
 * @param  array<string, list<list<string|int|null>>>  $tabs
 */
function workbookFixture(array $tabs): string
{
    $path = sys_get_temp_dir().'/workbook-'.uniqid().'.xlsx';

    $spreadsheet = new Spreadsheet;
    $spreadsheet->removeSheetByIndex(0);

    foreach ($tabs as $title => $rows) {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($title);

        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A1');
        }
    }

    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

/**
 * {@see workbookFixture()} as an upload, for posting to an importer's
 * `import.store` route.
 *
 * @param  array<string, list<list<string|int|null>>>  $tabs
 */
function uploadedWorkbook(array $tabs, string $name = 'workbook.xlsx'): UploadedFile
{
    return new UploadedFile(workbookFixture($tabs), $name, null, null, true);
}

/**
 * Assert the response flashed a toast of the given type.
 *
 * Every write answers `back()` with `Inertia::flash('toast', …)`, and a
 * refused one (a service `*Blocker()`) answers with an `error` toast rather
 * than a validation error — so the type is what tells success from refusal.
 */
function assertToast(TestResponse $response, string $type): TestResponse
{
    return $response->assertSessionHas('inertia.flash_data.toast.type', $type);
}

/**
 * A password that satisfies every rule in `config/auth.password_policy`.
 *
 * The factory password is `password`, which this deliberately is not: it fails
 * four of the six rules and is in every breach corpus there is.
 */
function compliantPassword(): string
{
    return 'Str0ng-Pass!word';
}

/**
 * Answer every Have I Been Pwned range lookup with "not found".
 *
 * The password policy includes `uncompromised` in every environment, so every
 * password-setting test would otherwise make a live HTTPS call — slow, broken
 * offline, and worse, failing **open**: `NotPwnedVerifier` treats a network
 * error as "not compromised", so the assertion would pass without checking
 * anything.
 *
 * An empty 200 body is a valid range response with no matching suffix. Pass
 * `$breached` to get the opposite: the body then carries that password's own
 * SHA-1 suffix, which is what a hit looks like.
 *
 * The factory is swapped rather than re-faked because `Http::fake()` *merges*
 * stubs and the first match wins — a second call would be silently overruled
 * by the suite-wide stub. Other hosts fall through to the real handler.
 */
function fakeBreachedPasswordLookup(?string $breached = null): void
{
    Http::swap(new Factory(app('events')));

    $body = $breached === null
        ? ''
        : substr(strtoupper(sha1($breached)), 5).':42';

    Http::fake(fn (Request $request) => str_contains($request->url(), 'api.pwnedpasswords.com')
        ? Http::response($body, 200)
        : null);
}
