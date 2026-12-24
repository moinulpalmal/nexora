<?php

namespace App\Http\Middleware;

use App\Enums\Theme;
use App\Listeners\CollapseNavGroupsOnLogin;
use App\Models\Admin\Company;
use App\Models\Admin\Role;
use App\Models\User;
use App\Services\Admin\BrandingService;
use App\Services\Admin\SelectedCompany;
use App\Services\Training\TrainingRegistry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * **A shared prop that affects rendering must be `Inertia::always()`**, or
     * it goes stale the moment anything does a partial reload: a partial reload
     * returns only the props it names, and no page author thinks to name a
     * shared prop they never passed. `auth` is wrapped for that reason. The
     * others are viewer-local (`sidebarOpen`, `collapsedNavGroups`, `theme`) or
     * static config (`name`), so nothing re-reads them after the first load.
     * See ARCHITECTURE.md §9.5.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            /*
             * The uploaded logo and favicon, or `null` for the defaults —
             * always, so a page saved on the Branding tab repaints the sidebar
             * logo on the redirect back without a full reload.
             */
            'branding' => Inertia::always(fn (): array => app(BrandingService::class)->urls()),
            /*
             * Always, because a partial reload is exactly when a revoked
             * permission must land: `useCan()` hides surfaces, and a page left
             * open through a permission change would otherwise go on offering
             * buttons the server now refuses.
             */
            'auth' => Inertia::always([
                'user' => $request->user(),
                'permissions' => $this->permissionsFor($request->user()),
                ...$this->companiesFor($request->user()),
            ]),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            /*
             * The width the user dragged the sidebar to, or `null` for the
             * default. Read once when `SidebarProvider` mounts, like
             * `sidebarOpen`, so it need not be `always`.
             */
            'sidebarWidth' => $request->user()?->sidebar_width,
            'collapsedNavGroups' => $this->collapsedNavGroups($request),
            'theme' => Theme::forRequest($request)->value,
            'passwordPolicy' => $this->passwordPolicy(),

            /*
             * The bell's count — always, so the live push can refresh it with
             * a partial reload of this one prop. `null` for a guest.
             */
            'notifications' => Inertia::always(
                $request->user() === null ? null : ['unread_count' => $request->user()->unreadNotifications()->count()],
            ),

            'broadcasting' => $this->broadcasting($request),

            /*
             * The guide covering this screen, for the header's help button —
             * always, because the layout draws the button and no page's
             * partial reload names this prop. The guide body is not shared;
             * the dialog fetches it from `training.panel` when it opens.
             */
            'training' => Inertia::always(
                $request->user() === null ? null : TrainingRegistry::forRoute($request->route()?->getName()),
            ),
        ];
    }

    /**
     * Where the browser's Echo client connects, or `null` when there is no live
     * push (a guest, or a broadcaster other than Reverb).
     *
     * Shared at runtime rather than baked into the bundle as `VITE_REVERB_*`, so
     * moving Reverb to another host or port needs a config change, not a
     * rebuild. Only the public app key travels; the secret never leaves the
     * server.
     *
     * @return array{key: string, host: string, port: int, scheme: string}|null
     */
    private function broadcasting(Request $request): ?array
    {
        if ($request->user() === null || config('broadcasting.default') !== 'reverb') {
            return null;
        }

        /** @var array{key: ?string, options: array{host: ?string, port: int|string|null, scheme: ?string}} $reverb */
        $reverb = config('broadcasting.connections.reverb');

        return [
            'key' => (string) $reverb['key'],
            'host' => (string) ($reverb['options']['host'] ?? $request->getHost()),
            'port' => (int) ($reverb['options']['port'] ?? 443),
            'scheme' => (string) ($reverb['options']['scheme'] ?? 'https'),
        ];
    }

    /**
     * The password policy, in the shape the checklist under each password
     * field renders from.
     *
     * Shared rather than passed per page because it is a static config read,
     * it is needed on a *guest* page (password reset) as well as authed ones,
     * and a password surface added later must not be able to ship without
     * stating the rules.
     *
     * `hint` is the machine-readable `passwordrules` attribute value Safari and
     * iOS Keychain read when generating a password; it is not what the
     * checklist displays.
     *
     * @return array<string, mixed>
     */
    private function passwordPolicy(): array
    {
        /** @var array{min_length: int, mixed_case: bool, letters: bool, numbers: bool, symbols: bool, uncompromised: bool} $policy */
        $policy = config('auth.password_policy');

        return [
            'minLength' => $policy['min_length'],
            'mixedCase' => $policy['mixed_case'],
            'letters' => $policy['letters'],
            'numbers' => $policy['numbers'],
            'symbols' => $policy['symbols'],
            'uncompromised' => $policy['uncompromised'],
            'hint' => Password::defaults()->toPasswordRulesString(),
        ];
    }

    /**
     * The sidebar groups the user has collapsed, from the `sidebar_groups` cookie.
     *
     * `['*']` straight after sign-in ({@see CollapseNavGroupsOnLogin}) means
     * "collapse every group", which `useNavGroups` expands to the full set.
     *
     * @return list<string>
     */
    private function collapsedNavGroups(Request $request): array
    {
        if ($request->session()->get('collapse_nav_groups')) {
            return ['*'];
        }

        $cookie = $request->cookie('sidebar_groups');

        if (! is_string($cookie) || $cookie === '') {
            return [];
        }

        return array_values(array_filter(
            array_map(trim(...), explode(',', $cookie)),
            fn (string $label): bool => $label !== '',
        ));
    }

    /**
     * The signed-in user's effective permission names.
     *
     * A super admin gets `['*']` rather than the whole catalogue — the
     * `Gate::before` bypass makes the list meaningless anyway, and `useCan()`
     * reads the wildcard. Hiding UI is not authorization; the route middleware
     * and the services' guards are.
     *
     * @return list<string>
     */
    private function permissionsFor(?User $user): array
    {
        if (! $user instanceof User) {
            return [];
        }

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            return ['*'];
        }

        return array_values(array_filter(
            $user->getAllPermissions()->pluck('name')->all(),
            is_string(...),
        ));
    }

    /**
     * The header switcher's data (ARCHITECTURE.md §9.10): the companies the
     * user may work in, and the one they are working in — resolved by
     * `SelectedCompany`, which also applies the fallback, so the switcher never
     * shows a company the server would not honour.
     *
     * @return array{companies: list<array{id: int, name: string, short_code: string}>, company: array{id: int, name: string, short_code: string}|null}
     */
    protected function companiesFor(?User $user): array
    {
        if ($user === null) {
            return ['companies' => [], 'company' => null];
        }

        $selected = app(SelectedCompany::class);
        $describe = fn (Company $company): array => [
            'id' => $company->id,
            'name' => $company->name,
            'short_code' => $company->short_code,
        ];

        $current = $selected->current();

        return [
            'companies' => array_values($selected->usable($user)->map($describe)->all()),
            'company' => $current === null ? null : $describe($current),
        ];
    }
}
