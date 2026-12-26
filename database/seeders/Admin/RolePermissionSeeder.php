<?php

namespace Database\Seeders\Admin;

use App\Models\Admin\Permission;
use App\Models\Admin\Role;
use App\Services\Admin\PermissionDescriptions;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the RBAC catalogue — the **only** place a permission is defined.
 *
 * Names follow `{module}.{resource}.{action}` (ARCHITECTURE.md §9.1). There is
 * no UI to create a permission: one that no code checks does nothing. Adding a
 * permission means adding it here, its sentence to {@see PermissionDescriptions}
 * (a test fails otherwise), and the check that uses it.
 *
 * Idempotent: it creates what is missing and re-syncs every role's permissions,
 * so it is safe to re-run after adding a module surface. On a deployed database,
 * ship new permissions with a migration that calls this seeder.
 */
class RolePermissionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Every permission the application ships with, grouped by `{module}.{resource}`.
     *
     * @var array<string, list<string>>
     */
    protected const array CATALOGUE = [
        'admin.users' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete', 'reset-password', 'assign-roles', 'assign-companies'],
        'admin.roles' => ['view', 'create', 'update', 'delete'],
        'admin.companies' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        'admin.countries' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // `view` alone: the catalogue is defined in code, never edited in the UI.
        'admin.permissions' => ['view'],
        // `view` alone: enums are code, like the permission catalogue.
        'admin.enums' => ['view'],
        // `view` alone: the audit trail is read, never written or corrected.
        'admin.audit-logs' => ['view'],
        /*
         * One pair per Application Settings tab, so the tabs are independently
         * gated: the hub opens for either `.view` and hides the tab the actor
         * cannot read.
         */
        'admin.mail-settings' => ['view', 'update'],
        'admin.quick-login' => ['view', 'update'],
        'admin.branding' => ['view', 'update'],
        'admin.import-limits' => ['view', 'update'],
        'admin.sent-mails' => ['view'],

        // One overview per ERP module; each opens the module's dashboard.
        'projects.dashboard' => ['view'],
        // The ERP's one customer list, kept per company (owner, 2026-11-02).
        'projects.settings.clients' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Kept per company, each starting with a starter set (owner, 2026-11-03).
        'projects.settings.product-categories' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        'projects.settings.products' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Kept per company; what will use an item is still to be named (owner, 2026-11-03).
        'projects.settings.verification-items' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Group-wide (§9.10): one list every company's suppliers are classified by (owner, 2026-11-02).
        'projects.settings.supplier-categories' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // The ERP's one supplier list, kept per company (owner, 2026-11-02).
        'projects.settings.suppliers' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Group-wide (§9.10): one list of procurement methods every company shares (owner, 2026-11-02).
        'projects.settings.tender-types' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Group-wide (§9.10): one list of units of measure every company shares, seeded (owner, 2026-11-02).
        'projects.settings.units' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Group-wide (§9.10): one catalogue of standards and its categories, seeded (owner, 2026-11-02).
        'projects.settings.certification-categories' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        'projects.settings.certifications' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete'],
        // Projects → Management (owner, 2026-12-22): one permission set behind all six stage lists.
        // `change-stage` moves a project between lists; `reopen` is the extra word to leave Completed or
        // Cancelled. `view-all` sees every project in the company; `view` alone (owner, 2026-12-26) sees
        // only the projects the actor manages or is an active member of — see `ProjectVisibility`.
        'projects.management.projects' => ['view', 'view-all', 'create', 'update', 'delete', 'restore', 'force-delete', 'change-stage', 'reopen'],
        // The team under a project's manager, kept on the Project Details page (owner, 2026-12-23;
        // `delete` replaced by `activate`/`deactivate` on 2026-12-26 — a member is deactivated, never
        // removed, so completed work always keeps its author). Seeing the team needs only
        // `projects.management.projects.view`.
        'projects.management.members' => ['create', 'update', 'activate', 'deactivate'],
        // The papers a tender needs, kept on the Project Details page (owner, 2026-12-23). Seeing them,
        // opening a file and downloading it need only `projects.management.projects.view`; `upload`
        // adds and removes the files, and `TenderDocumentUploadGuard` decides who of the team may.
        'projects.management.tender-documents' => ['create', 'update', 'delete', 'upload'],
        // The goods a tender asks for, kept on the Project Details page (owner, 2026-12-23). Seeing them
        // needs only `projects.management.projects.view`; `TenderProductGuard` adds who of the team may write.
        'projects.management.tender-products' => ['create', 'update', 'delete'],
        // Work a project manager assigns to a team member, with a deadline, on every phase (owner,
        // 2026-12-26). Seeing the list needs only `projects.management.projects.view`; `report` is the
        // assignee's submission (the manager may also file it), `review` is the manager's accept or
        // return. Extending a deadline is `update`; commenting needs no permission, only the project's
        // `view` plus `ProjectTaskGuard`'s team lock. Unfinished tasks of a lower-ranked stage block a
        // forward stage change (`ProjectTaskGateGuard`).
        'projects.management.tasks' => ['create', 'update', 'delete', 'restore', 'force-delete', 'report', 'review'],
        'accounting.dashboard' => ['view'],
        'hrm.dashboard' => ['view'],
        'hrm.departments' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete', 'import'],
        // Group-wide (§9.10): one list every company shares.
        'hrm.designations' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete', 'import'],
        // `create-account` opens an employee's sign-in account; `view-compensation`
        // shows and edits the salary (owner, 2026-10-29).
        'hrm.employees' => ['view', 'create', 'update', 'delete', 'restore', 'force-delete', 'import', 'create-account', 'view-compensation'],
    ];

    /**
     * Permissions a role's rules would match but the role must not receive.
     *
     * Designations are shared by every company, so an HR officer — who works
     * for one — may add and correct them but not remove one from all of them
     * (owner, 2026-10-29). Tender types, units of measure, certifications and
     * certification categories are shared the same way, so a project manager is
     * held to the same rule (owner, 2026-11-02).
     * Applied after
     * {@see self::ROLES}; an administrator can still grant one to a role by hand.
     *
     * @var array<string, list<string>>
     */
    protected const array ROLE_EXCLUSIONS = [
        'hr-officer' => [
            'hrm.designations.delete',
            'hrm.designations.restore',
            'hrm.designations.force-delete',
        ],
        'project-manager' => [
            'projects.settings.tender-types.delete',
            'projects.settings.tender-types.restore',
            'projects.settings.tender-types.force-delete',
            'projects.settings.units.delete',
            'projects.settings.units.restore',
            'projects.settings.units.force-delete',
            'projects.settings.certification-categories.delete',
            'projects.settings.certification-categories.restore',
            'projects.settings.certification-categories.force-delete',
            'projects.settings.certifications.delete',
            'projects.settings.certifications.restore',
            'projects.settings.certifications.force-delete',
        ],
    ];

    /**
     * Permissions no role but super-admin receives by rule.
     *
     * Each one is a read or a switch that is sensitive in itself: the audit trail
     * is every recorded value in the application, the mail settings hold SMTP
     * credentials, the sent-mail log shows every recipient's mail, quick
     * login signs anyone in as anyone, and the import limits decide how much
     * memory one upload may take from the server. An administrator can still grant one to a
     * role by hand; this only keeps the rules below from handing them out.
     *
     * @var list<string>
     */
    protected const array SUPER_ADMIN_ONLY = [
        'admin.audit-logs.view',
        'admin.mail-settings.view',
        'admin.mail-settings.update',
        'admin.quick-login.view',
        'admin.quick-login.update',
        'admin.import-limits.view',
        'admin.import-limits.update',
        'admin.sent-mails.view',
    ];

    /**
     * Each role's permissions, as rules rather than lists, so a permission added
     * to the catalogue later reaches the right roles without editing this.
     *
     * A rule is a name prefix (`admin.`), a suffix starting with a dot (`.view`),
     * or a whole-name pattern where `*` stands for one segment (`settings.*.view`).
     * `super-admin` is synced to everything; it also passes every check through
     * `Gate::before`, so its list is informational.
     *
     * @var array<string, list<string>>
     */
    protected const array ROLES = [
        Role::SUPER_ADMIN => [],
        'admin' => ['admin.', 'settings.'],
        // `.view-all` is listed beside `.view` (owner, 2026-12-26): the suffix match is exact (anchored
        // on the end of the name), so `.view` alone would not also catch `projects.management.projects.
        // view-all` — a viewer needs both to see every company's whole portfolio.
        'viewer' => ['.view', '.view-all'],
        'project-manager' => ['projects.'],
        'accountant' => ['accounting.'],
        'hr-officer' => ['hrm.'],
        // The narrowest seeded role (owner, 2026-12-26): an employee's account granted this role can
        // open the projects they manage or are an active member of, report on their own tasks, and
        // upload the tender papers they are responsible for — nothing else. `upload` is only the route's
        // lock: `TenderDocumentUploadGuard` still asks whose document it is. The rules are suffix-anchored
        // on the full resource *and* action so none collides with a similarly-named sibling (`.view` would
        // not stop at `.view-all`, so the project segment is spelled out instead of relying on a prefix).
        'project-member' => ['.management.projects.view', '.management.tasks.report', '.management.tender-documents.upload'],
    ];

    /**
     * Seed the roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = $this->seedPermissions();

        foreach (self::ROLES as $name => $rules) {
            $role = Role::findOrCreate($name, 'web');

            $role->syncPermissions(
                $name === Role::SUPER_ADMIN
                    ? $permissions
                    : $permissions->filter(
                        fn (Permission $permission): bool => $this->matchesAny($permission->name, $rules)
                            && ! in_array($permission->name, self::ROLE_EXCLUSIONS[$name] ?? [], true),
                    ),
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Every catalogued permission name, in catalogue order.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::CATALOGUE as $resource => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$resource}.{$action}";
            }
        }

        return $names;
    }

    /**
     * Create every catalogued permission.
     *
     * Models are returned rather than names so the role sync does not have to
     * resolve them through the permission cache. Eloquent's `firstOrCreate`
     * rather than spatie's `findOrCreate`, which is typed to its contract; the
     * cache is cleared around the whole run in {@see self::run()}.
     *
     * @return Collection<int, Permission>
     */
    protected function seedPermissions(): Collection
    {
        return collect(self::names())->map(
            fn (string $name): Permission => Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']),
        );
    }

    /**
     * Determine whether a permission name matches any of the given rules.
     *
     * @param  list<string>  $rules
     */
    protected function matchesAny(string $permission, array $rules): bool
    {
        if (in_array($permission, self::SUPER_ADMIN_ONLY, true)) {
            return false;
        }

        foreach ($rules as $rule) {
            $matched = match (true) {
                str_contains($rule, '*') => $this->matchesPattern($permission, $rule),
                str_starts_with($rule, '.') => str_ends_with($permission, $rule),
                default => str_starts_with($permission, $rule),
            };

            if ($matched) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether a permission name matches a `*` pattern, where `*`
     * stands for exactly one dot-free segment.
     */
    protected function matchesPattern(string $permission, string $pattern): bool
    {
        $regex = '/^'.str_replace('\*', '[^.]+', preg_quote($pattern, '/')).'$/';

        return preg_match($regex, $permission) === 1;
    }
}
