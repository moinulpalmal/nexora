<?php

namespace App\Providers;

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\BrandingSetting;
use App\Models\Admin\Company;
use App\Models\Admin\Country;
use App\Models\Admin\MailSetting;
use App\Models\Admin\Permission;
use App\Models\Admin\QuickLoginSetting;
use App\Models\Admin\Role;
use App\Models\Hrm\Department;
use App\Models\Hrm\Designation;
use App\Models\Hrm\Employee;
use App\Models\ImportLimit;
use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\CertificationCategory;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCategory;
use App\Models\ProjectManagement\TenderType;
use App\Models\ProjectManagement\Unit;
use App\Models\ProjectManagement\VerificationItem;
use App\Models\SheetImport;
use App\Models\User;
use App\Services\Admin\MailSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Mailer\Transport\TransportInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Every model that may appear in a polymorphic column, by its stored alias.
     *
     * Aliases are kebab-case singular, matching the URL vocabulary rather than
     * the class name — the point is that the stored value does not track the
     * class. **This map is also the audit viewer's model allow-list**, so the
     * list of auditable types can never drift from what is actually mapped.
     *
     * @var array<string, class-string<Model>>
     */
    public const array MORPH_MAP = [
        'user' => User::class,
        'role' => Role::class,
        'company' => Company::class,
        'country' => Country::class,
        'department' => Department::class,
        'designation' => Designation::class,
        'employee' => Employee::class,
        'client' => Client::class,
        'project' => Project::class,
        'product-category' => ProductCategory::class,
        'product' => Product::class,
        'verification-item' => VerificationItem::class,
        'tender-type' => TenderType::class,
        'supplier-category' => SupplierCategory::class,
        'unit' => Unit::class,
        'supplier' => Supplier::class,
        'certification-category' => CertificationCategory::class,
        'certification' => Certification::class,
        'permission' => Permission::class,
        'mail-setting' => MailSetting::class,
        'quick-login-setting' => QuickLoginSetting::class,
        'branding-setting' => BrandingSetting::class,
        'sheet-import' => SheetImport::class,
        'import-limit' => ImportLimit::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureRouteBindings();
        $this->configureAuthorization();
        $this->configureDevCommands();
        $this->configureMailer();
    }

    /**
     * Store polymorphic types as short aliases rather than class names.
     *
     * `audit_logs.auditable_type` is the reason this exists: without a map,
     * moving or renaming a model orphans its entire history.
     *
     * **`enforceMorphMap`, not `morphMap`.** The enforcing variant throws when an
     * unmapped model is used in a morph, so a model added later fails loudly on
     * its first audit instead of quietly writing a class name a future rename
     * would orphan. Adding a model to {@see self::MORPH_MAP} is part of adding a
     * model.
     *
     * The map is global: spatie/laravel-permission writes
     * `model_has_roles.model_type` through the same `getMorphClass()`, so it was
     * registered before any role was ever assigned.
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap(self::MORPH_MAP);
    }

    /**
     * `{project}` on the Projects → Management **writes** resolves only within
     * the stage of the route it was reached from (owner, 2026-12-22): a project
     * that was moved to another stage meanwhile is a 404, like another company's
     * row. Each stage's routes carry a `stage` default. Soft-deleted rows are
     * found only on the restore and permanent-delete routes, as
     * `Route::...->withTrashed()` does for the settings lists — and on `show`,
     * the one read, which finds a project in any stage (owner, 2026-12-23).
     *
     * Registered here and not in the route file, so it survives `route:cache`.
     */
    private function configureRouteBindings(): void
    {
        Route::bind('project', function (string $value, \Illuminate\Routing\Route $route): Project {
            $method = $route->getActionMethod();

            // The details page finds the project whatever its stage, deleted or
            // not: the controller forwards an old link to the current stage
            // (ARCHITECTURE.md §8.9). The company scope still applies.
            // So do the two reads of a tender document's file, `showFile` and
            // `downloadFile` (owner, 2026-12-23): a file stays readable after the
            // project has moved to another stage.
            if (in_array($method, ['show', 'showFile', 'downloadFile'], true)) {
                return Project::query()->withTrashed()->findOrFail($value);
            }

            $stage = ProjectStage::from((string) ($route->defaults['stage'] ?? ''));

            $query = Project::query()->inStage($stage);

            if (in_array($method, ['restore', 'forceDelete'], true)) {
                $query->withTrashed();
            }

            return $query->findOrFail($value);
        });
    }

    /**
     * Grant the super-admin role every ability.
     *
     * Returning null rather than false leaves every other check untouched, so
     * a normal user still falls through to the permission check. Because this
     * bypass wins over everything, self-protection rules ("you cannot delete
     * yourself", "the last super admin stays") live in the services as
     * `*Blocker()` guards, not in gates — see ARCHITECTURE.md §9.1.
     *
     * @see Role::SUPER_ADMIN
     */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (User $user): ?bool => $user->hasRole(Role::SUPER_ADMIN) ? true : null);
    }

    /**
     * Processes `php artisan dev` runs alongside the framework defaults
     * (server, default queue, logs, vite).
     *
     * Mail has its own queue so a slow SMTP server never delays other jobs.
     */
    protected function configureDevCommands(): void
    {
        DevCommands::artisan('queue:listen --queue=mail --tries=3 --timeout=0', 'mail');
        DevCommands::artisan('schedule:work', 'schedule');
    }

    /**
     * Register the `database` mailer, whose transport is built from the mail
     * server saved on Application Settings → Mail Server.
     *
     * Registered after the mail manager resolves, so a request that sends no
     * mail never reads the setting.
     */
    protected function configureMailer(): void
    {
        $this->callAfterResolving('mail.manager', function (MailManager $manager): void {
            $manager->extend(
                MailSettingService::MAILER,
                fn (): TransportInterface => $this->app->make(MailSettingService::class)->transport($manager),
            );
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults($this->passwordPolicy(...));
    }

    /**
     * The application's password policy, assembled from `config/auth.php`.
     *
     * There is no environment branch here, and that is the point. The starter
     * kit read `app()->isProduction() ? Password::min(12)->… : null`, so
     * `Password::default()` fell through to Laravel's bare `min(8)` everywhere
     * else and the test suite exercised a policy the application never enforces.
     *
     * @see config('auth.password_policy')
     */
    protected function passwordPolicy(): Password
    {
        /** @var array{min_length: int, mixed_case: bool, letters: bool, numbers: bool, symbols: bool, uncompromised: bool} $policy */
        $policy = config('auth.password_policy');

        $rule = Password::min($policy['min_length']);

        if ($policy['mixed_case']) {
            $rule->mixedCase();
        }

        if ($policy['letters']) {
            $rule->letters();
        }

        if ($policy['numbers']) {
            $rule->numbers();
        }

        if ($policy['symbols']) {
            $rule->symbols();
        }

        if ($policy['uncompromised']) {
            $rule->uncompromised();
        }

        return $rule;
    }
}
