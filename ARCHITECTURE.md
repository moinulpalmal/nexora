# Nexora — Architecture

The authoritative map of this repository: which module owns each concern, where every kind of class
belongs, how routes and pages are named, and which files must be edited to register a new surface.
**Read it before planning any change.** If the code on disk disagrees with it, the disk is the fact
and this file is the bug — fix it in the same change ([§12](#12-keeping-this-file-in-sync)).

It is a decision log as much as a map: a rule states *why*, and a decision the owner made carries
`(owner, date)` so the next agent inherits it instead of re-litigating it. Nexora was bootstrapped
from the patterns of the sibling project `compozit-suite`; rules marked *(from compozit)* were proven
there first. Section numbers follow compozit's where code comments cite them, so a few numbers are
reserved or skipped on purpose.

---

## 1. What this application is

Nexora is a **general-purpose ERP for small organizations**, not built for any one organization
or industry: one installation serves a single company or a small group of companies (owner,
2026-10-28). **Keep it organization- and industry-neutral** — no client names or industry-specific
wording in code, docs, sample data or fixtures (owner, 2026-10-29). This repository holds its **foundation**: the application shell, authentication, roles and permissions, the audit trail, and
the Admin module (users, roles, the permission catalogue, the audit log, application settings and
sent mail). Business modules are added on top of it, one module per folder in every layer
([§4](#4-the-organizing-rule)).

The first business modules are **Project Management**, **Accounts** and **HRM**. Each is a 🧪 POC,
two with their first slices built (Projects → Settings → Clients, Product Categories, Products, Suppliers, Supplier Categories, Tender Types, Units of Measure, Certification Categories, Certifications, Verification Items; HRM → Departments, Designations, Employees);
their agreed scope is in [§5](#5-module-registry) and in their module docs.

Accounts are **created by administrators only** — there is no public registration — and sign in with
their **email or username** (owner, 2026-10-26).

## 2. Stack

| Concern | Choice | Why |
| --- | --- | --- |
| Framework | Laravel 13, PHP 8.4 | — |
| Frontend | Inertia v3 + React 19 + TypeScript, React Compiler | One codebase, server-driven routing, no API layer |
| UI | Tailwind CSS 4 + **daisyUI 5**, all 35 themes | Replaced the starter kit's shadcn/Radix entirely (owner, 2026-10-26); `@radix-ui/react-slot` is the one Radix package kept, for `asChild` |
| Selects | `downshift` combobox ([§8.5](#85-selects-are-comboboxes)) | No native `<select>` anywhere |
| Routes in JS | Laravel Wayfinder (`formVariants: true`) | Typed, generated route and form helpers ([§8.2](#82-generated-code--never-edited)) |
| Auth | Laravel Fortify — `resetPasswords()` only | No registration, no email verification, no 2FA (owner, 2026-10-26) |
| RBAC | `spatie/laravel-permission` v8, teams off | Permission-gated routes, super-admin `Gate::before` ([§9.1](#91-rbac-roles--permissions)) |
| Audit | `owen-it/laravel-auditing` 14.0.6 | Same package and model shape as compozit ([§9.3](#93-audit-logging)) |
| Live push | Laravel Reverb + `@laravel/echo-react` | The notification bell ([§9.7](#97-notifications--broadcasting)) |
| Spreadsheets | `phpoffice/phpspreadsheet` (read), `openspout/openspout` (write) | The mapped-import engine ([§9.13](#913-spreadsheet-imports)) — reading every worksheet of an `.xlsx`/`.xls`, and writing the template and rejected-rows workbooks (owner, 2026-10-28) |
| Database | MySQL (development, `nexora`), in-memory SQLite (tests) | [§13.1](#131-the-suite-never-touches-the-development-database) |
| Build | Vite 8, ESLint 9, Prettier 3 | Standard Vite rather than the starter's vite-plus, to match compozit (owner, 2026-10-26). `vite.config.ts` splits React and Inertia into their own long-cached chunks (owner, 2026-12-22) |
| Tests | Pest 5 (+ browser plugin), PHPStan level 7 (Larastan), Pint | [§13](#13-commands) |

## 3. Top-level layout

```
app/
  Actions/Fortify/            ResetUserPassword
  Commands/                   One class per write (§7): CommandResult at the root, then
                              Commands/{Module}/{Verb}{Resource}Command and each resource's
                              {Resource}DeletionGuard, plus the collaborators several commands share
                              (Admin/UserGuards, SyncUserRoles, SyncUserCompanies, Hrm/EmployeeAccount).
                              Settings/ holds the user's own account writes (UpdateProfileCommand).
                              NOT Artisan commands — those are Console/
  Concerns/                   Model, request, controller & command traits: Audited, HasStatus,
                              Listable, BelongsToCompany (§9.10), ProvidesOptions, *ValidationRules
                              (incl. MasterDataValidationRules), RoleAssignmentRules,
                              RespondsWithCommandResult, WritesRowByRow
  Console/Commands/           SyncEnums (`php artisan enums:sync`), TrainingGaps (`training:gaps`),
                              SendTenderDocumentReminders (`tender-documents:send-reminders`, the
                              application's first scheduled task — §9.7), SendProjectTaskReminders
                              (`project-tasks:send-reminders`, the second — §9.7)
  Contracts/                  Auditable, IdentifiedEnum, LabelledEnum
  Data/{Module}/              The readonly input DTO of each write, e.g. Data/Hrm/DepartmentData
  Enums/                      FilterType, RecordStatus, Theme, EnumRegistry (module-less)
  Enums/Admin/                AuditEvent, MailEncryption, MailTransport
  Enums/Imports/              DuplicateAction, ImportStatus, SheetFileType (§9.13)
  Enums/ProjectManagement/    ProjectStage (the project lifecycle), ProjectBillingMethod (documentation/projects.md §4)
  Exceptions/Admin/           MailNotConfiguredException
  Exceptions/Imports/         SheetImportException
  Http/Controllers/           HomeController, NotificationController (module-less)
  Http/Controllers/Admin/     User, Role, Company, Permission, AuditLog, ApplicationSetting,
                              MailSetting, QuickLoginSetting, BrandingSetting, SentMail, Enum
  Http/Controllers/Settings/  Profile, Security, Appearance, CompanySelection (the user's own account)
  Http/Controllers/Imports/   SheetImportController — the abstract base every importer extends
  Http/Controllers/Training/  TrainingController (index, show, panel)
  Http/Controllers/ProjectManagement/, Accounting/, Hrm/
                              DashboardController each — the 🧪 POC overviews (§5);
                              ProjectManagement/ also Client, ProductCategory, Product, Supplier,
                              SupplierCertification (a supplier's held certifications and their
                              files, written from the Certifications dialog, not the supplier's own
                              form), SupplierCategory,
                              TenderType, Unit, CertificationCategory, Certification, VerificationItem,
                              ProjectMember (a project's team, written from its details page) and
                              TenderDocument (its tender checklist and their files, same page) and
                              TenderProduct (its tender product list, same page) and
                              ProjectTask, ProjectTaskComment (the project's tasks and their threads,
                              same page);
                              Hrm/ also Department, DepartmentImport, Designation, DesignationImport,
                              Employee, EmployeeImport
  Http/Middleware/            KeepFlashForBackgroundRequests, EnsureUserIsActive, EnsurePasswordIsChanged,
                              HandleAppearance, HandleInertiaRequests
  Http/Resources/{Module}/    One JsonResource per listed model — the row shape a query returns (§7)
  Http/Requests/              ListRequest, BulkRequest (module-less) + Admin/, Settings/, Hrm/,
                              ProjectManagement/,
                              Imports/ (ImportConfirmRequest, shared by every importer)
  Listeners/                  CollapseNavGroupsOnLogin, StampLastLogin (module-less)
  Listeners/Admin/            RecordLogin, RecordLogout, RecordFailedLogin, RecordSentMail
  Mail/Admin/                 UserWelcomeMail, UserPasswordResetMail, MailSettingTestMail
  Models/User.php             (at the root — Laravel's auth convention)
  Models/SheetImport.php, ImportLimit.php   (at the root — the import engine's own records, §9.13)
  Models/Admin/               Role, Permission, Company, AuditLog, MailSetting, QuickLoginSetting,
                              BrandingSetting, SentMail
  Models/Hrm/                 Department, Employee (company-scoped, §9.10), Designation (group-wide, §9.10)
  Models/ProjectManagement/   Client, Supplier (company-scoped, §9.10 — the ERP's one customer
                              and one supplier list), ProductCategory (company-scoped, seeded per
                              company — §9.14), Product (company-scoped, in its company's
                              ProductCategory), SupplierCategory, TenderType, Unit,
                              CertificationCategory, Certification (group-wide, §9.10),
                              VerificationItem (company-scoped, no code), Project (company-scoped,
                              one table behind the six Management stage lists, §5), ProjectMember
                              (company-scoped, part of its project and audited on it, §9.3),
                              TenderDocument + TenderDocumentFile (the same: part of the project, audited
                              on it, files on a private disk — §9.3), TenderProduct (the same: a
                              product, quantity, unit and estimated price on the project's tender
                              list, audited on the project — §9.3), ProjectTask (the same: one piece of
                              work on the project, writable on every stage but Completed or Cancelled,
                              audited on the project — §9.3, §9.14), ProjectTaskComment +
                              ProjectTaskCommentFile (a task's thread and its files; only a comment's
                              deletion is audited, on the project), SupplierCertification +
                              SupplierCertificationFile (the same: part of the supplier, audited on
                              it, files on the same private disk — §9.3, §9.14)
  Notifications/Admin/        AccountChanged
  Notifications/ProjectManagement/  TenderDocumentAssigned, TenderDocumentDeadlineReminder,
                              TenderProductChanged, ProjectTaskAssigned, ProjectTaskSubmitted,
                              ProjectTaskReviewed, ProjectTaskDeadlineReminder (§9.7)
  Observers/                  ActorObserver
  Providers/                  AppServiceProvider, FortifyServiceProvider, RepositoryServiceProvider
                              (every repository interface → its Eloquent class, §7)
  Queries/{Module}/           One class per read a screen needs, e.g. Queries/Hrm/DepartmentListQuery
  Repositories/{Module}/      {Resource}Repository (the interface) beside Eloquent{Resource}Repository
                              — the only place that touches a table (§7). Admin/ also holds the
                              write-only repositories of the four single-row application settings
                              (mail server, quick login, branding, import limits), whose readers stay
                              static (§9.4, §9.5)
  Services/Admin/             infrastructure only (§7): SelectedCompany (§9.10), AuditRecorder,
                              PermissionDescriptions, PermissionService, EnumService, AuditLogService,
                              MailSettingService (the mailer), QuickLoginService, BrandingService
                              (the disk and the cache), UserCredentialMailer, AvatarStorage (the
                              avatar file on the `public` disk, §9.6). Every resource service is gone:
                              writes are commands (§7)
  Services/Hrm/               DepartmentImportBlueprint (the first real importer),
                              DesignationImportBlueprint, EmployeeImportBlueprint — a blueprint stays
                              a service (§9.13)
  Services/ProjectManagement/ infrastructure of the Projects module (§7): ProjectFileStorage (renamed
                              from TenderDocumentStorage, 2026-12-26, when task attachments needed the
                              same private `local` disk, allowed types and gated responses — a directory
                              per owner), TenderDocumentNotifier (who hears about a tender document,
                              §9.7), TenderProductNotifier (the manager, when someone else changes the
                              tender product list), ProjectTaskNotifier (who hears about a task, §9.7)
  Services/Training/          TrainingRegistry (reads config/training.php), TrainingGapFinder
  Services/Imports/           the mapped-import engine (§9.13): ImportRunner, SheetReader,
                              ImportBlueprint, ImportRegistry, the DTOs ImportLimits/Outcome/Preview
config/                       audit.php, permission.php, reverb.php, broadcasting.php,
                              training.php (the guide registry), sheet-import.php (+ Laravel's)
database/
  migrations/                 flat — the migrator does not recurse
  seeders/Admin/              RolePermissionSeeder, SuperAdminSeeder, DemoUserSeeder, CountrySeeder
  seeders/ProjectManagement/  UnitSeeder (the standard units of measure), CertificationCategorySeeder,
                              CertificationSeeder (the standard certifications), ProductCategorySeeder
                              (back-fills each company's starter set) — §9.14;
                              DemoProjectDataSeeder and TenderDocumentSeeder (invented sample rows,
                              non-production only; the latter gives every Upcoming project a file-less
                              tender checklist and can be run alone); TenderProductSeeder (the same for
                              the tender product list); ProjectTaskSeeder (the same, 2026-12-26: a
                              realistic mix of statuses and an overdue one, for any undeleted project
                              with an active team and no tasks yet, runnable alone)
public/
  images/training/            guide screenshots, {key}/{shot}.png, committed. Never public/training/:
                              Apache would serve that folder instead of the /training route
resources/
  css/app.css                 Tailwind + daisyUI, field-grid utilities, the Nikosh @font-face
  fonts/nikosh.woff2          Bangla font — a repaired copy; never replace with a fresh download (§9.5)
  views/app.blade.php         root template (theme before first paint)
  views/mail/                 layout.blade.php + admin/*.blade.php
  js/
    app.tsx                   Inertia entry, layout resolution (§8.1)
    actions/ routes/ wayfinder/   GENERATED by Wayfinder — never edit (§8.2)
    components/ui/            daisyUI primitives (button, dialog, combobox, sidebar, …) and the
                              application's document-viewer (image / PDF modal, §8.9)
    components/shared/        used by two or more modules (list toolbar, pagination, the
                              no-company panel, the audit history dialog, …)
    components/admin/         Admin-only dialogs and panels
    components/notifications/ the bell
    components/{projects,accounting,hrm}/   sample-data.ts for each 🧪 POC overview;
                              projects/ also the client, product category, product, supplier, supplier
                              category, tender type, unit, certification category,
                              certification, verification item and project form dialogs, the
                              supplier Certifications dialog and its nested certification form and
                              files dialogs, the
                              project stage dialog and `project-stage-routes.ts`
                              (the Project Details page is `pages/projects/management/projects/show.tsx`,
                              its Overview tab `project-overview-tab.tsx`);
                              hrm/ also the department, designation and employee form dialogs
    components/training/      the manual: vocabulary, guide loader, language toggle, the header's ?,
                              table of contents; guides/{general,admin,settings,projects,hrm,shared}/
                              (§5) — projects/ holds clients, product categories, products, suppliers, supplier categories, tender types, units,
                              certification categories, certifications, verification items;
                              hrm/ departments, designations, employees
    components/*.tsx          the app shell (sidebar, header, nav, logo, theme picker, …)
    hooks/                    use-can, use-list-filters, use-form-dialog, use-appearance, …
    layouts/                  app, auth, settings
    lib/                      utils (cn), daisy-class-groups, themes, echo, enums (GENERATED)
    pages/                    one file per Inertia page, path mirrors the URL (§6.4)
    types/                    index.ts re-exports auth, admin, hrm, imports, navigation, projects,
                              training, ui
routes/
  web.php                     `/`, dashboard, notifications; requires admin.php, settings.php
  admin.php                   the Admin module
  settings.php                the user's own account settings
  training.php                the in-app manual (ungated)
  projects.php, accounting.php, hrm.php   the ERP modules (🧪 POC: an overview each; projects.php
                              also, under projects/settings/, clients, product categories, products, suppliers, supplier categories, tender types, units, certification categories,
                              certifications, verification items, and a projects/management/ group
                              of the six project stage lists, looped over `ProjectStage` (§5, §6.2);
                              hrm.php also departments,
                              designations, employees and their imports)
  channels.php                private broadcast channels
tests/
  Feature/                    root: apparatus tests (Listable, EnumRegistry, PasswordPolicy, …)
  Feature/Admin/ Auth/ Settings/ Training/ ProjectManagement/ Accounting/ Hrm/
  Feature/Repositories/{Module}/  each Eloquent repository against the database: company scope,
                              filters, sort, audit and actor stamps, usage counts (§7)
  Unit/Commands/{Module}/     each command's guards against mocked repositories — no database
  Feature/Imports/            the import engine (§9.13), proved against Fixtures/Imports/
  Fixtures/Imports/           stand-in importers (model, blueprint, controller, routes) for those tests
  Browser/                    Pest browser tests (§13.2); Browser/Training/ holds the help-dialog
                              test and the screenshot recipes
  Pest.php, TestCase.php      safety guards and helpers
documentation/                module reference docs (§14)
.claude/                      settings.json (hooks; enabledPlugins: claude-security, superpowers,
                              claude-code-setup, caveman — the last from the akramsystems-plugins
                              marketplace registered there; `/claude-security` scans write a
                              self-ignored CLAUDE-SECURITY-<timestamp>/), hooks/ (architecture-sync,
                              docs-sync — §12), skills/
.serena/                      Serena project config and memories
```

## 4. The organizing rule

**Layer first, module second** *(from compozit)*. There is no `app/Modules/`. Every layer folder
(`Http/Controllers`, `Http/Requests`, `Http/Resources`, `Commands`, `Queries`, `Repositories`,
`Data`, `Models`, `Services`, `Enums`, `Listeners`, `Mail`, `Notifications`, `resources/js/pages`,
`resources/js/components`, `database/seeders`, `tests/Feature`) is split by module, **one level
deep**:

```
app/Http/Controllers/Admin/UserController.php
app/Commands/Admin/CreateUserCommand.php
app/Queries/Admin/UserListQuery.php
app/Repositories/Admin/UserRepository.php          the interface
app/Repositories/Admin/EloquentUserRepository.php  beside it, not in an Eloquent/ subfolder
resources/js/pages/admin/users/index.tsx
tests/Feature/Admin/UserTest.php
```

Anything that belongs to no module sits **at the root of its layer**: `ListRequest`, `Listable`,
`FilterType`, `RecordStatus`, `Theme`, `HomeController`, `NotificationController`,
`CollapseNavGroupsOnLogin`. A file moves into a module folder only when exactly one module owns it.

**`Imports/` is the one infrastructure folder that looks like a module and is not** *(from compozit;
owner, 2026-10-28)*. The spreadsheet-import engine ([§9.13](#913-spreadsheet-imports)) serves every
module and belongs to none, but it is a dozen classes, so it gets an `Imports/` folder in each layer it
touches (`Services`, `Enums`, `Exceptions`, `Http/Controllers`, `Http/Requests`) instead of crowding
the roots. It has no route file, no permissions and no pages of its own: each importer's routes,
permission and blueprint live in the module that owns the table. Its two models sit at the root of
`Models/`, and its value objects live beside it in `Services/Imports/` rather than in a separate
DTO layer.

`App\Models\User` stays at the root of `Models/` because the auth stack, Fortify and spatie expect it
there; it is administered by the Admin module.

## 5. Module registry

| Module | Status | Namespace | Route file | Name prefix | URL prefix | Pages |
| --- | --- | --- | --- | --- | --- | --- |
| Platform (shell) | ✅ | root of each layer | `routes/web.php` | — | `/` | `pages/dashboard.tsx`, `pages/auth/*` |
| **Admin** | ✅ | `Admin` | `routes/admin.php` | `admin.` | `admin/` | `pages/admin/*` |
| **Settings** (own account) | ✅ | `Settings` | `routes/settings.php` | `profile.`, `security.`, `appearance.`, `user-password.`, `company-selection.` | `settings/` | `pages/settings/*` |
| **Training** (in-app manual) | ✅ | `Training` | `routes/training.php` | `training.` | `training/` | `pages/training/*` |
| **Projects** (Project Management) | 🧪 POC | `ProjectManagement` | `routes/projects.php` | `projects.` | `projects/` | `pages/projects/*` |
| **Accounting** (menu: Accounts) | 🧪 POC | `Accounting` | `routes/accounting.php` | `accounting.` | `accounting/` | `pages/accounting/*` |
| **HRM** | 🧪 POC | `Hrm` | `routes/hrm.php` | `hrm.` | `hrm/` | `pages/hrm/*` |

📋 **Planned** means the scope and names are agreed but **nothing exists on disk yet**. 🧪 **POC**
(owner, 2026-10-28) means the module has its route file, its `{module}.dashboard.view` permission,
an invokable `DashboardController` and one overview page, `pages/{module}/dashboard.tsx`, which shows
**sample data** from `components/{module}/sample-data.ts` under a "Preview" banner
(`components/shared/preview-banner.tsx`). The route, permission, role and controller stay; the page
body and the sample data are **throwaway**, replaced when the first real slice lands. At that point,
follow [§11](#11-adding-a-new-module) for the rest and switch the status to ✅.

**Admin** owns: users (create, edit, deactivate, soft delete, restore, force delete, set password,
assign roles, grant companies, avatar), roles (with the permission picker), the Company master
([§9.10](#910-multi-company)), the Country master (group-wide, restorable, seeded with the ISO 3166-1
list — [§9.14](#914-master-data-and-deletion-guards)), the read-only permission catalogue, the read-only enum catalogue
([§9.8](#98-the-enum-registry)), the
audit log viewer, the Application Settings hub (Mail Server, Quick Login, Branding, Import Limits tabs)
and Sent Mails. Full
reference: [`documentation/admin.md`](documentation/admin.md).

**Settings** is the signed-in user's own account — profile (photo, name, phone, username, email),
password, theme and the selected company (the header switcher, [§9.10](#910-multi-company)). It is not a place for application configuration; that is Admin → Application
Settings. Reference: [`documentation/settings.md`](documentation/settings.md).

**Training** is the in-app manual: one guide per screen in English and Bangla, read at `/training`,
`/training/{key}` and in the header's **?** dialog. It serves every module and belongs to none, so it
is its own module (owner, 2026-10-27, ported from compozit). It owns no models, migrations or
permissions — **any signed-in user reads any guide**, including the guide to a screen they cannot open
yet. Guides are **TSX files in git**, not database rows (both languages are required props, so a
one-language guide fails the type check); the registry is `config/training.php`; screenshots are
captured from invented data by `composer training:screens`. **Every GET screen must be registered**
(`pending` is enough) or `TrainingGapsTest` fails the suite. Reference:
[`documentation/training.md`](documentation/training.md).

### The ERP modules (🧪 POC — an overview each, the rest planned)

**Build order: Company (Admin, [§9.10](#910-multi-company)) → Projects → Accounting → HRM**
(owner, 2026-10-28). Projects comes first, so a small slice of a later module ships with it:
**HRM-lite** (Employees, Departments, Designations). The customer list, once planned as Accounting →
Customers, is Projects' own **Clients** (owner, 2026-11-02).

**Projects** runs client projects from contract to billing request: projects for a client,
milestones, tasks, members (Employees, each with a per-contract billing rate), approved timesheets,
and budget against actual. It raises billing requests; it never issues invoices. Namespace
`ProjectManagement`, prefix `projects.` so permission names stay short. **Every list built so far is
a setup list under Projects → Settings** (§6.2; owner, 2026-11-04); only Overview sits directly under
Projects. **Built so far: the
`ProjectStage` enum** (Upcoming, Evaluation, Running, On Hold, Completed, Cancelled — one stage at a
time, free moves, reopening a closed one behind its own permission; owner, 2026-11-02) and **Clients**
(`projects/settings/clients`; owner, 2026-11-02) — **the ERP's one customer list**, company-scoped and
restorable in the `hrm/departments` shape, with bulk delete and no import. Projects owns it because
every project needs a client before Accounting exists; Accounting's invoices will point at the same
rows. **Product Categories** (`projects/settings/product-categories`; owner, 2026-11-03) are company-scoped and
restorable in the Clients shape, without import, and **every company starts with a 13-row starter
set** (§9.14). **Products** (`projects/settings/products`; owner, 2026-11-03) are the first thing to point at
a category: company-scoped and restorable in the Suppliers shape, each in one of its company's
categories, which `ProductCategoryDeletionGuard` then guards.
**Tender Types** (`projects/settings/tender-types`; owner, 2026-11-02) — how a project was procured —
are group-wide, the second ERP exception to §9.10, in the `hrm/designations` shape without import.
**Suppliers** (`projects/settings/suppliers`; owner, 2026-11-02) are **the ERP's one supplier list** — Projects
keeps it as it keeps clients, and Accounting's bills will point at the same rows — company-scoped and
restorable in the Clients shape, plus TIN/BIN, trade licence and one bank account, each classified by
a required **Supplier Category** (`projects/settings/supplier-categories`), group-wide (the third ERP exception
to §9.10) and guarded against deletion while suppliers use it — the `Employee` → `Designation`
pairing. **A supplier names a country and holds any number of catalogue certifications** (owner,
2026-12-26): `country_id` (required in the form, nullable in the database, no backfill) points at
Admin's group-wide `Country`; **held certifications** — `SupplierCertification` + `SupplierCertificationFile`,
a catalogue `Certification`, a certificate number, issue and expiry dates, remarks and several
scanned files each, `unique(supplier_id, certification_id)` — are *part of* the supplier (not
`Auditable` themselves, ActorObserver stamps only, audited on the supplier as `CertificationsChanged`
— §9.3), managed from a **Certifications dialog** opened by clicking the suppliers list's new
Certifications cell (its codes, an expired one marked) — a new interaction (the cell itself is the
trigger), not the supplier's own form. A certification is picked category-then-certification,
cascading **client-side** from page props, not a `searchUrl` (§8.5's one exception). Viewing or
downloading a held file is the **second** audited read (§9.3). Files reuse `ProjectFileStorage`'s
disk, viewer and gated routes; the path nests under the suppliers resource:
`projects.settings.suppliers.certifications.*` (§6.2). A country or a certification a supplier
names cannot be deleted (`CountryDeletionGuard`, `CertificationDeletionGuard` — §9.14), and
permanently deleting a supplier sweeps its certificate files off disk first. Neither Suppliers nor
its certifications has an import. **Units of Measure** (`projects/settings/units`, model `Unit`; owner,
2026-11-02) — what a quantity is counted in, with a printed symbol and the decimal places a quantity
in it takes — are group-wide, the fourth ERP exception to §9.10, in the Tender Types shape without
import, and **seeded** with a standard set (`UnitSeeder`, §9.14) because no BOQ or bill line can be
written without them. Tender product lines reference a unit (and a product) since 2026-12-23, so a unit in use cannot be deleted (§9.14).
**Certifications** (`projects/settings/certifications`; owner, 2026-11-02) are a **catalogue of standards** —
ISO 9001, amfori BSCI, CE, the BSTI mark — not certificates anyone holds (a held certificate, with its
number and expiry, is its own table pointing here — a supplier's held certifications, above, owner
2026-12-26). Each has a required **Certification
Category** (`projects/settings/certification-categories`) — the Supplier → Supplier Category pairing, both
group-wide (the fifth and sixth ERP exceptions to §9.10), restorable, without import and **seeded**
(`CertificationCategorySeeder`, `CertificationSeeder`, §9.14). A certification's code is unique; its
name is unique per version. A certification a supplier holds cannot be deleted (`CertificationDeletionGuard`,
§9.14).
**Verification Items** (`projects/settings/verification-items`; owner, 2026-11-03) are company-scoped and
restorable in the Product Categories shape, **with no code** (name, description, status only), no
import and no starter set; what will use an item is still the owner's to name, so it has no
deletion guard yet.
**Projects has two sections** (§6.2): **Settings**, the setup lists above, and **Management**
(owner, 2026-12-22), where the working screens go — agreed to hold **Projects, Milestones, Tasks,
Members, Timesheets and Billing Requests**. Management is Projects' section alone for now; it
reverses the 2026-11-04 rule that a working screen sits beside Settings.
**Management → Projects is built (owner, 2026-12-22): six lists over one table** — Upcoming,
Evaluation, Running, On Hold, Completed and Cancelled, one per `ProjectStage`, the menu reading
Projects → Management → Upcoming (`projects/management/upcoming`). A `Project` is company-scoped and
restorable, belongs to a client and a project manager (an Employee), may name a tender type, and
carries a billing method, a currency (one of the active countries' currency codes — there is no
currency master), dates, a budget, a status and its stage. Its **code is generated**
(`{COMPANY}-PRJ-{YYYY}-{0001}`, per company and year, deleted rows counted) and it is **created only on
Upcoming**; it reaches the other lists through *Change stage* (`change-stage`; leaving Completed or
Cancelled also needs `reopen`), and a Completed or Cancelled project cannot be edited until reopened.
One controller, one page and one permission set (`projects.management.projects.*`) serve all six:
see §6.2 for how the routes are named and bound. Stage history is the audit trail, not a table. A
client, a tender type and an employee are now guarded against deletion while a project names them
(§9.14), and so is the company.
**Each project has a details page** (owner, 2026-12-23; `projects.management.{stage}.show`, §8.9) from
which every operation on it is done and where the later slices will be added, and it carries three
**tender fields** — security amount, submission date and time, description — required once a tender
type is chosen.
**A project has a team under its manager** (owner, 2026-12-23): **Project members** — employees, each with
a role on the project — added, re-roled, deactivated and activated on the details page behind
`projects.management.members.{create,update,deactivate,activate}`; seeing the team needs only the
project's `view`. **A member is deactivated, never deleted** (owner, 2026-12-26, superseding the
original "removed" shape): `project_members.status` marks the live roster, but the row is permanent, so
a completed task or a past tender-document responsibility keeps naming its author. Deactivating a
member who carries an open task or a tender-document responsibility requires naming a successor —
another active member of the same team — and transfers both to them in the same write; with nothing to
transfer, none is asked for. The unique index on `(project_id, employee_id)` counts an inactive row
too, so re-adding the same employee is refused and pointed at Activate instead. A member row is *part
of* its project, so it cascades with it, owes no deletion guard of its own and is **audited on the
project, not on itself** (§9.3); the employee is master data, so an employee **actively** on any team
cannot be deleted (§9.14) — a deactivated membership no longer blocks it, but a task still naming the
employee does, through its own foreign key. Every team-lock guard (tender-document upload, tender
products, tasks) now checks **active** membership only. The manager is not also a member, and a
Completed or Cancelled project's team is read-only until it is reopened. Routes
`projects.management.{stage}.members.*`
(§6.2) are written by `ProjectMemberController`.
**A tender has a checklist of papers** (owner, 2026-12-23): **Tender documents** — a name, a description,
remarks, an upload deadline, an optional responsible team member and any number of files (image, PDF,
DOCX) — on the details page behind `projects.management.tender-documents.{create,update,delete,upload}`,
writable **only while the project is Upcoming** and read-only on every other stage. Like a member, a
document and its files are *part of* the project: they cascade with it and are **audited on the project**
(§9.3). The files live on a **private disk** and are reached only through gated `view` / `download` routes,
each of which is audited too; `upload` carries a second lock (§9.1) — only the
responsible member or the manager, a super admin excepted. The responsible member and the manager are notified, and reminded daily
(§9.7). A member who is responsible for a document cannot be removed (§9.14). The files are shown by the
application's shared **document viewer** (`components/ui/document-viewer.tsx`: an image fitted with zoom and
rotate, a PDF in the browser's reader, a DOCX download-only). Routes `projects.management.{stage}.tender-documents.*`
(§6.2) are written by `TenderDocumentController`.
**A tender has a product list** (owner, 2026-12-23): **Tender products** — a product from Projects → Settings →
Products, a quantity in a unit of measure, an optional estimated unit price in the project's currency, a
description, a delivery timeline and remarks — on the details page behind
`projects.management.tender-products.{create,update,delete}`, writable **only while the project is Upcoming**.
Like a member or a tender document, a line is *part of* the project: it cascades with it and is **audited on the
project** (§9.3). **Its product is picked in two steps** (owner, 2026-12-26): a product category first, then the
product, whose combobox fetches that category's active products from `projects.settings.products.options` — the
first call site of `searchUrl` (§8.5) — so the details page no longer ships the company's catalogue. The category
is a picker only; nothing stores it. Writing carries a second lock (§9.1): the actor must be the project's manager or a team member
(a super admin excepted). The manager is told when someone else changes the list (§9.7). The product and the
unit are master data, so a product or unit on any line cannot be deleted (§9.14). Routes
`projects.management.{stage}.tender-products.*` (§6.2) are written by `TenderProductController`.
**A project has tasks, on every phase** (owner, 2026-12-26): one piece of work — a **name**, an optional
**description** and **remarks**, a **deadline** and an **assignee** (one of the project's own, **active**
team members) — on the details page's Tasks tab, behind
`projects.management.tasks.{create,update,delete,restore,force-delete,report,review}`. Unlike members,
tender documents or tender products, tasks are writable on **every stage but Completed or Cancelled**, not
Upcoming alone. A task is *part of* its project: it cascades with it, is restorable like the project
itself, and its **lifecycle** is audited on the *project* (§9.3) — its own comment thread is not. Its
assignee is carried twice: `project_member_id`, the live link (nulled if the member row is ever gone,
though a member is only ever deactivated — §9.14), and `assignee_employee_id`, the durable record copied
onto the row at write time, so a completed task still names who did it after its member leaves the team.
**The lifecycle**: `pending` → the assignee (or, on their behalf, the project manager) files a **report** —
words, files, or both, on the private disk `ProjectFileStorage` already serves tender documents from
(renamed, §3) — → `submitted` → the **manager alone** reviews it, accepting (`completed`, the only status
that clears the stage gate below) or returning it with a reason (`returned`, reported again). **A completed
task takes no further report** (owner, 2026-12-26). **Its
thread** holds the report, a return's reason, a deadline **extension**'s reason (required only when a new
deadline is **later** than the old one — moving it earlier is an ordinary edit) and ordinary comments from
the manager or any **active** team member; a comment, and only a comment, may be deleted by its author or
the manager, and that one deletion **is** audited (`AuditEvent::TaskCommentDeleted`) — the thread is
otherwise the unaudited record of what was said. **Unfinished tasks block a forward stage change**
(`ProjectTaskGateGuard`, owner, 2026-12-26): a move to a stage ranked strictly higher
(`ProjectStage::rank()`) is refused while a lower-ranked task is not `completed`, binding everyone; moving
backwards, to On Hold, or to Cancelled is never gated. `UpdateProjectCommand` gained the mirror rule:
a project's dates cannot be saved so as to strand a task's deadline outside them. Routes
`projects.management.{stage}.tasks.*` and nested `….tasks.{task}.comments.*` (§6.2) are written by
`ProjectTaskController` and `ProjectTaskCommentController`. Notified, best effort, through
`ProjectTaskNotifier` (§9.7): the assignee on assignment, the manager on submission, the assignee on
review, and both daily while a task nears or passes its deadline
(`project-tasks:send-reminders`, §9.7, §13).
The module stays 🧪 while its overview still shows sample data; the sidebar group is already a
list of links, each behind its own `useCan`. Reference:
[`documentation/projects.md`](documentation/projects.md).

**Accounting** keeps each company's double-entry ledger: chart of accounts, fiscal years (default
July–June), BDT plus foreign-currency vouchers with approval, and statements. It also owns
**sales invoices** — to Projects' clients, the one customer list — and **supplier bills**, to
Projects' suppliers, the one supplier list (owner, 2026-11-02). It is named *Accounting*, not
*Accounts*, because "account" already means a sign-in account here; the menu may still say Accounts.
Reference: [`documentation/accounting.md`](documentation/accounting.md).

**HRM** holds each company's workforce: org structure, employees, shifts, attendance and leave
(phase 1), payroll under the Bangladesh Labour Act (phase 2), and recruitment, appraisal and
separation (phase 3). **An Employee may be an application user** (owner, 2026-10-29, reversing the
2026-10-28 rule that creating an employee never creates an account): `employees.user_id` is an
optional, unique link, and ticking *Application user* on the form (`hrm.employees.create-account`)
makes `Commands\Hrm\EmployeeAccount` open a sign-in account through `CreateUserCommand` — username the lowercased
employee ID, no role, the employee's company granted, a temporary password that must be changed at
first sign-in (§9.2). There is no stored flag: an application user is a linked account that is
active. The account follows the employee (details copied on every save; closed, never deleted, when
unticked, deactivated or deleted); a User still need not be an employee, and an import never opens
an account. The employee's monthly salary sits behind `hrm.employees.view-compensation`.
**Built so far: Departments** (`hrm/departments`, with import) — the first company-scoped master
table — **Designations** (`hrm/designations`, with import), the first group-wide one (§9.10), and
**Employees** (`hrm/employees`, with import), company-scoped with an employee ID and email unique
across the group. The module stays 🧪 while its overview still shows sample data; the sidebar group is already
a list of links, each behind its own `useCan`. Reference: [`documentation/hrm.md`](documentation/hrm.md).

## 6. Naming conventions

### 6.1 Backend classes

| Kind | Name | Place |
| --- | --- | --- |
| Controller | `{Resource}Controller`, singular | `Http/Controllers/{Module}/` |
| Form request | `{Resource}{Action}Request` (`UserStoreRequest`); a list's is `{Resource}IndexRequest extends ListRequest` | `Http/Requests/{Module}/` |
| Command | `{Verb}{Resource}Command` (`CreateDepartmentCommand`), one write per class, `handle()` returning `CommandResult` | `Commands/{Module}/` |
| Deletion guard | `{Resource}DeletionGuard` — the sentence shared by the delete commands | `Commands/{Module}/` |
| Query | `{Resource}{What}Query` (`DepartmentListQuery`), one read per class | `Queries/{Module}/` |
| Repository | `{Resource}Repository` (interface) + `Eloquent{Resource}Repository`, side by side | `Repositories/{Module}/` |
| Input DTO | `{Resource}Data`, `final readonly`, built by the form request's `toData()` | `Data/{Module}/` |
| API resource | `{Resource}Resource` — the row shape a query returns | `Http/Resources/{Module}/` |
| Service (infrastructure only) | `{Thing}Service` — shared machinery that is not a use case (`SelectedCompany`, `AuditRecorder`, mail, branding, the import engine) | `Services/{Module}/` |
| Model | singular | `Models/{Module}/` |
| Enum | singular, `implements IdentifiedEnum` (or `LabelledEnum`), registered in `EnumRegistry` | `Enums/` or `Enums/{Module}/` |
| Listener | `Record{Thing}`, `{Verb}{Thing}` | `Listeners/` or `Listeners/{Module}/` |
| Validation rules shared by requests | `{Topic}ValidationRules` trait | `Concerns/` |

**Exceptions to "one level deep":** `ListRequest`, `BulkRequest`, `HomeController` and `NotificationController` live
at the layer root because they belong to no module. **There are no Policy classes**: authorization is
route middleware plus service guards ([§9.1](#91-rbac-roles--permissions)) (owner, 2026-10-26).

Create files with `php artisan make:* --no-interaction`.

### 6.2 Routes and permissions

- One route file per module, required from `routes/web.php`; every route in it shares the module's
  name prefix and URL prefix.
- Resource routes use `Route::resource()->only([...])->middlewareFor([...], 'permission:...')`;
  extra verbs are named `{resource}.{verb}` (`admin.users.restore`, `admin.users.force-delete`).
- **Permission names are `{module}.{resource}.{action}`, kebab-case** — `admin.users.reset-password`.
  The format is enforced by `RbacTest`.
- URL segments are kebab-case plurals (`admin/audit-logs`, `admin/sent-mails`).
- **A module may group its screens under a named section** (`settings` owner, 2026-11-04;
  `management` owner, 2026-12-22; Projects is the only module that uses either so far). The
  vocabulary is a **closed allow-list** — `settings` (setup lists) and `management` (working
  screens) — and `RbacTest` (`PERMISSION_NAME_PATTERN`) is the one place that enforces it. A section
  is a sidebar parent row, a URL segment, a route-name segment and a permission segment: the menu
  reads Projects → Settings → Clients, the URL `projects/settings/clients`, the route name
  `projects.settings.clients.index`, the permission `projects.settings.clients.view`. The resource
  of such a permission is `settings.clients` / `management.projects`
  (`PermissionDescriptions::resourceOf()`). **Management → Projects is the one screen that is
  several lists** (owner, 2026-12-22): one table cut by stage, so the menu reads Projects →
  Management → Upcoming, the URL is `projects/management/{stage}`, the list's route name
  `projects.management.{stage}` (no `.index`) and its writes `projects.management.{stage}.{verb}`
  (`update`, `destroy`, `stage`, `bulk-stage`, `restore`, `force-delete`, `bulk-destroy`,
  `bulk-force-delete`; `store` on `upcoming` only), while the six lists share **one** permission set,
  `projects.management.projects.{view,create,update,delete,restore,force-delete,change-stage,reopen}`,
  one controller (`ProjectController`) and one page (`pages/projects/management/projects/index.tsx`,
  [§6.4](#64-frontend-pages)). `routes/projects.php` loops over `ProjectStage::cases()` and gives each
  route a `stage` default; `AppServiceProvider::configureRouteBindings()` resolves `{project}` only
  **inside that stage** (soft-deleted rows only on restore and permanent delete), so a project moved
  elsewhere meanwhile is a 404, like another company's row. The page picks its routes from
  `components/projects/project-stage-routes.ts`. Each stage also has `show`, the details page
  (owner, 2026-12-23, [§8.9](#89-a-details-page-shows-one-record-and-everything-done-to-it)): the one
  route whose `{project}` resolves in **any** stage, deleted rows included, so that an old address can
  forward to the current one. **The team under a project** (owner, 2026-12-23) adds
  `projects.management.{stage}.members.{store,update,deactivate,activate}`
  (`{project}/members[/{member}][/deactivate|activate]`, `scopeBindings()` so another project's member
  is a 404) behind a second resource of the same section,
  `projects.management.members.{create,update,deactivate,activate}` (owner, 2026-12-26, replacing
  `delete` — a member is deactivated, never deleted); it has no list or `view` of its own — the team
  is read on `show`. **The tender checklist** (owner, 2026-12-23) adds, the same way,
  `projects.management.{stage}.tender-documents.{store,update,destroy}`
  (`{project}/tender-documents[/{tenderDocument}]`), `….files.{store,destroy}` (`/files[/{file}]`) and the
  two file reads `….files.view` (inline) and `….files.download`, all `scopeBindings()`, behind a third
  resource of the section, `projects.management.tender-documents.{create,update,delete,upload}` — the reads
  need only the project's `view`, and **resolve `{project}` in any stage** (the controller methods
  `showFile` / `downloadFile` join `show` in `AppServiceProvider::configureRouteBindings()`), so a file stays
  readable after the project moves on; they are files and not screens, listed in
  `config/training.php → ignore_routes`. **The tender product list** (owner, 2026-12-23) adds, the same way,
  `projects.management.{stage}.tender-products.{store,update,destroy}` (`{project}/tender-products[/{tenderProduct}]`,
  `scopeBindings()`) behind a fourth resource of the section,
  `projects.management.tender-products.{create,update,delete}`; it has no list, `view` or file reads of its own —
  the lines are read on `show`. **Tasks** (owner, 2026-12-26) add, the same way,
  `projects.management.{stage}.tasks.{store,update,destroy,restore,force-delete,report,review}`
  (`{project}/tasks[/{task}][/restore|force|report|review]`, `scopeBindings()`, `restore`/`force-delete`
  `->withTrashed()` as the settings lists' do) behind a fifth resource of the section,
  `projects.management.tasks.{create,update,delete,restore,force-delete,report,review}`; nested under it,
  `….tasks.{task}.comments.{store,destroy}` and the thread's two file reads, `….comments.{comment}.files.
  {file}.view|download` — not screens, listed in `config/training.php → ignore_routes` — gated only by the
  project's own `view` (commenting needs no permission of its own, only `ProjectTaskGuard`'s team lock).
  Classes
  stay one level deep in the module folder ([§4](#4-the-organizing-rule)). **A section has no page of
  its own**, and a module has at most one segment of this kind per permission. **Settings holds setup
  lists, Management holds the working screens**: the 2026-11-04 rule that a working screen "stays
  beside Settings, not in it" is superseded (owner, 2026-12-22). **Management is Projects' section
  alone for now**; another module adopting it, or a third section name, needs the owner's word, an
  entry in the allow-list and an edit here.
- **A Settings list may itself gain a nested sub-resource** (owner, 2026-12-26: Suppliers' held
  certifications is the first — `projects.settings.suppliers.certifications.*`,
  `suppliers/{supplier}/certifications[/{supplierCertification}][/files[/{file}]]`), the same shape
  §6.2 already gives Management → Projects' members and tender documents: `scopeBindings()`, the two
  file-read GETs declared `->withTrashed()` on `{supplier}` so the dialog opens read-only once a
  supplier is deleted, and no permission of its own — reading needs the list's `.view`, writing its
  `.update`. The parameter is `{supplierCertification}`, never `{certification}` (the latter would
  bind the catalogue `Certification` model by convention); `Supplier` needs a
  `supplierCertifications()` relation (alongside its own-named `certifications()`) purely so Laravel's
  scoped binding resolver — which looks up `Str::plural(Str::camel($childParam))` on the parent — finds
  it, the same reason `Project::tenderDocuments()` exists for `{tenderDocument}`.

### 6.3 Database

- Tables are snake_case plurals; the audit table is `audit_logs` (not the package's `audits`).
- Every user-editable table gets `inserted_by` / `last_updated_by` (nullable FKs to `users`,
  `nullOnDelete`) stamped by `ActorObserver` ([§9.3](#93-audit-logging)).
- An active/inactive flag is `status char(1) default 'A'` cast to `RecordStatus`
  ([§9.3.1](#931-activeinactive-status)), never a boolean.
- Migrations stay flat in `database/migrations/`. The starter's `users` migration was edited in
  place while the project had no deployed data (owner, 2026-10-26); **from now on, schema changes are
  new migrations**.

### 6.4 Frontend pages

The page path mirrors the URL: `admin/users` → `pages/admin/users/index.tsx`,
`projects/settings/clients` → `pages/projects/settings/clients/index.tsx`. A single-record screen
with no collection is a flat file (`pages/admin/application-settings.tsx`). One page per list; create,
edit and every other action are dialogs on it ([§8.6](#86-every-list-is-paginated-sortable-and-filtered-per-column)).
A record that needs more than a row has a **details page** beside its list, `{resource}/show.tsx`
([§8.9](#89-a-details-page-shows-one-record-and-everything-done-to-it)); it does not replace the list's
dialogs, it reuses them.

### 6.5 Components

`components/ui/` holds primitives; `components/{module}/` holds what one module uses;
`components/shared/` holds what **two or more modules** use. **A component is promoted to `shared/`
when a second module imports it**, not when a second screen in the same module does *(from
compozit)*.

### 6.6 TypeScript types

`types/index.ts` re-exports one file per area (`auth.ts`, `admin.ts`, `hrm.ts`, `imports.ts`,
`navigation.ts`, `projects.ts`, `training.ts`, `ui.ts`).
Shared Inertia props are typed in `types/global.d.ts` (`InertiaConfig.sharedPageProps`).

## 7. Request lifecycle

**Commands write, queries read, repositories are the only thing that touches a table** (owner,
2026-12-14). This replaced the earlier shape, where a `{Resource}Service` held every write and
controllers built their own read queries: the owner asked for thin controllers, a read side that can
be named, and writes a later JSON API, the console or a job can reuse unchanged.

| Step | Owns | Never does |
| --- | --- | --- |
| Route middleware | `auth`, `permission:` | business rules |
| Form request | validation, input normalisation (`prepareForValidation`), `toData()` | authorization beyond the route |
| Controller | orchestration only — call a query or a command, map the result to a toast, `back()` | decide a rule, or touch a model |
| Command | one write, its guards, its audit side-effects, and the transaction when it spans rows | read the request, or render |
| Query | one read, shaped through its `Http/Resources` resource | write anything |
| Repository | every read and write of one table, through the model so audit and actor stamps still fire | business rules |
| Model | casts, scopes, relations, `FILTERABLE`/`SORTABLE` | business rules |

Controllers stay short (~5 lines per write action), and a command is reached only through its own
guards, so nothing can write past a rule — that is why the guards moved out of controllers and into
the commands ([§9.1](#91-rbac-roles--permissions)).

**A refusal is a result, not an exception.** `CommandResult` (at the root of `Commands/`) is `ok`,
`refused` (a sentence plus `warning`/`error`) or `bulk` (the rows done and a sentence for each row a
guard kept). `Concerns\RespondsWithCommandResult` turns any of them into
`Inertia::flash('toast', [...])` + `back()`
([§8.8](#88-toasts-carry-severity-and-they-clear-themselves)); a console or API caller reads the same
fields. **Refusal copy is the command's** (it is the reason), **success copy is the caller's** (it is
wording for a screen).

A command is a plain class resolved from the container — **there is no command bus** (owner,
2026-12-14): a bus buys middleware nobody needed and hides which class answers a call. One command
calls another directly, and the outermost one owns the `DB::transaction` so nested calls join it.

**Queries return the paginator, mapped `->through()` the resource** — never the resource collection,
which would nest rows under `data.data` and break `resources/js/types/ui.ts` and the shared
pagination component.

## 8. Frontend wiring

### 8.1 Layout resolution — `resources/js/app.tsx`

`auth/*` → `AuthLayout`; the exact list `settings/profile|security|appearance` →
`[AppLayout, SettingsLayout]`; everything else → `AppLayout`. A new account page joins by being added
to that list, deliberately.

### 8.2 Generated code — never edited

- **Wayfinder** writes `resources/js/actions/`, `routes/` and `wayfinder/` (git-ignored, regenerated
  by the Vite plugin and by `php artisan wayfinder:generate --with-form`). Import controller actions
  from `@/actions/App/Http/Controllers/...` and named routes from `@/routes/...`.
- **`php artisan enums:sync`** writes `resources/js/lib/enums.ts` from `EnumRegistry`
  ([§9.8](#98-the-enum-registry)). `EnumRegistryTest` fails when it drifts.

### 8.3 Navigation

`components/app-sidebar.tsx` builds one group per module (`Platform`, `Admin`, `Projects`, `Accounts`,
`HRM`); each link is included
only when `useCan('{module}.{resource}.view')` passes, and an empty group is not rendered. **Hiding a
link is convenience, not authorization.** A group's item may be a **parent row** (`NavParent`,
Projects → Settings, owner, 2026-11-04): it links nowhere, opens its links under it and is hidden
when none of them are visible. Its open state shares the groups' set and cookie under the key
`Projects/Settings`; Projects → Management (owner, 2026-12-22, [§6.2](#62-routes-and-permissions)) is
the second parent row, keyed `Projects/Management`, built with the six project stage lists (it sits
above Settings and shows when `projects.management.projects.view` passes). `SidebarMenuSub` is `display: none` in the icon rail, so `NavMain` draws a
parent's links flat there. The one exception is **Training** (Platform, under
Dashboard), which has no `useCan` because the manual is open to everyone. The header's **?**
(`TrainingHelpButton`, beside the bell in `app-sidebar-header.tsx`) is not a nav item; it renders only
when the `training` prop names a guide for the screen. Groups collapse; the state lives in the `sidebar_groups`
cookie (unencrypted, read server-side into `collapsedNavGroups`) and every group starts collapsed after
sign-in (`CollapseNavGroupsOnLogin`).

**The sidebar is resizable, and its width is a user preference, not a cookie** (owner, 2026-12-14).
A sub-menu row is indented twice over, so a setup list's name — "Certification Categories" — did not
fit the fixed 16rem. `SidebarResizeHandle` (in `components/ui/sidebar.tsx`, rendered last inside
`<Sidebar>`) drags the right edge between **12rem and 24rem**; dragging below 10rem snaps to the icon
rail and persists that collapse through the `sidebar_state` cookie, and double-click or `Home`
restores 16rem. Unlike the open/closed state, the width is kept on the user row
(`users.sidebar_width`, pixels, `null` = default) like the theme, so it follows the person between
devices: `AppShell` commits a finished drag to `PATCH settings/sidebar-width`
(`Commands\Settings\UpdateSidebarWidthCommand`, audited, no toast). Desktop only — the mobile sheet
keeps its 18rem. **A nav label that is still clipped carries a tooltip**, and only then
(`hooks/use-is-truncated.ts`); a top-level row's tooltip stays what it was, the icon rail's.

### 8.4 Inertia v3 notes

- Inertia v3 ships no Axios. A read that is not a page visit (live uniqueness check, record history,
  the bell's list) is a plain `fetch` with an `AbortController` and the
  `X-Requested-With: XMLHttpRequest` header — without it `StartSession` records the JSON URL as the
  "previous URL" and a later `back()` lands there.
- **A background read never uses up flash data** (owner, 2026-12-26). Laravel drops errors and toasts
  at the end of the next request, and a `fetch` landing between a form post and its redirect swallowed
  them. `KeepFlashForBackgroundRequests` (web group) re-flashes for any non-Inertia XHR or JSON
  request and the websocket handshake; a new background endpoint needs nothing of its own.
- Forms use `<Form {...Controller.action.form()}>` with uncontrolled fields (`name`/`defaultValue`).
  A form with a file goes multipart automatically; Wayfinder spoofs `PUT` as `POST` + `_method`.

### 8.5 Selects are comboboxes

There is no native `<select>`: `components/ui/combobox.tsx` (downshift) is the only picker. A
disabled combobox renders no hidden input — **disabled means absent, not empty** *(from compozit)*.
Values are compared as strings.

**A list too long to ship is fetched: `searchUrl`** (owner, 2026-12-26; first and reference call
site, the tender product dialog's Product box). The endpoint is a GET on the owning resource named
`{resource}.options`, taking `?q=` plus whatever narrows it and answering
`{data: [{value, label, hint}]}`; `hooks/use-option-search.ts` debounces it 400 ms with an
`AbortController` and the `X-Requested-With` header of [§8.4](#84-inertia-v3-notes). It is **JSON,
not a screen**, so it goes in `config/training.php → ignore_routes`, and it is declared **before**
its resource route or `options` is captured as `{resource}`. Two rules make it behave: the caller
passes the one option it already knows (the record being edited) as `options`, which the component
shows until the first result lands, and the route is gated by the permission of the **screen that
needs the picker**, not of the master table it reads.

**A dependent picker clears what it fed** (owner, 2026-12-26): where one combobox narrows another —
Product category → Product — the second is `disabled` until the first has a value (so nothing is
posted for it and the server's `required` rule still answers), carries a hint saying why, and
changing the first **clears** the second rather than leaving the two disagreeing. **A second cascade,
a second exception** (owner, 2026-12-26): the supplier Certifications dialog's category →
certification picker is the same `disabled`/clears-on-change shape, but cascades **entirely on the
client** rather than through `searchUrl` — the certification catalogue is short and group-wide, and
the list's own filter cell needs the whole thing anyway, so the page ships `certificationCategories`
and `certifications` as plain props instead of a live search endpoint.

### 8.6 Every list is paginated, sortable and filtered per column

- **Backend:** the model declares `FILTERABLE` (`array<literal-string, FilterType>`) and `SORTABLE`
  and uses `Concerns\Listable`; the request extends `ListRequest`. Wire format:
  `?filter[col]=&sort=&direction=&per_page=&page=`. Unknown sort or filter keys are validation errors;
  page sizes are an allow-list (10/25/50/100).
- **`LIKE` filters escape with an explicit `ESCAPE '!'`**, because SQLite has no default escape
  character and a backslash-escaped `%` matched every row there (found 2026-10-26).
- **Frontend:** `hooks/use-list-filters.ts` (400 ms debounce, reset to page 1, refresh on focus) with
  `components/shared/{list-toolbar,column-filter-row,sortable-header,pagination}.tsx`. The reference
  page is `pages/admin/users/index.tsx`.
- **The one exception is Admin → Enums** (owner, 2026-11-02): a short catalogue read from code
  (`EnumRegistry`), not a table, drawn as one card per enum grouped by module, with a search box and
  a module filter applied in the browser and no pagination. Another code-defined catalogue may take
  the same shape; a database table never does.
- A list that reads newest first overrides `ListRequest::defaultDirection()`; core keys (`sort`,
  `direction`, `per_page`, `filter`) always win over a surface's extra `filterValues()`.
- **Bulk actions** *(owner, 2026-10-29; first on Companies and Departments)*: a tick-box column, a
  header box that ticks **every row on this page** — never "everything matching the filter" — and
  `components/shared/bulk-action-bar.tsx` with the action, confirmed through `ConfirmActionDialog`
  `fields` (hidden `ids[]`). `hooks/use-row-selection.ts` drops the selection on any page or filter
  change; its `selectable` callback keeps a row the action cannot take out of the selection. The
  server takes `Http\Requests\BulkRequest` (`ids`, at most one page), re-runs each row's guard and
  writes **row by row through the service**, so every row is audited; a refused row is reported in a
  `warning` toast, the rest still go. A restorable list offers bulk delete on Active and bulk
  permanent delete on Deleted, each behind its single-row permission. Routes `{x}/bulk` and
  `{x}/bulk/force` are declared before the resource.

### 8.7 Modals never light-dismiss; menus always do

`components/ui/dialog.tsx` (native `<dialog>`) refuses backdrop clicks and Escape; the X is always
shown. A closed dialog unmounts its children, so reopening re-seeds from props — Cancel really
cancels. Menus (`dropdown-menu.tsx`, the combobox) keep light dismiss *(from compozit)*.

### 8.8 Toasts carry severity, and they clear themselves

Every outcome is `Inertia::flash('toast', ['type' => ..., 'message' => ...])`, shown by
`hooks/use-flash-toast.ts`. `success` — it worked. `warning` — refused, and the actor can clear the
cause (a role still assigned to users). `error` — refused by a rule no work lifts (yourself, the last
super admin, the super-admin role). `info` — something the user did not ask for (a live push). All
dismiss after 5 s. Tests assert the type with `assertToast($response, 'warning')`.

### 8.9 A details page shows one record and everything done to it

*(owner, 2026-12-23; first and reference: Projects → Management,
`pages/projects/management/projects/show.tsx`.)* A record that will gather its own child records gets a
page at `{list URL}/{record}`, route `….show`, gated by the list's `view` permission:

- **A link back to its list**, breadcrumbs from the record (`setLayoutProps`), identity and actions on
  top, then **tabs** (owner, 2026-12-24 — the page had grown to nine stacked blocks): **Overview** first and
  by default, holding a summary of the record and its facts, then one tab per child list. The open tab is in
  the address as `?tab={key}` (Overview has none; an unknown value is Overview), switched with a client-side
  `router.replace` so it costs no request, and kept by a refresh, by a write that answers `back()`, and by the
  redirect `show` makes when the record's address changes. A link to the page that is about one child list
  (a notification) names its tab. The summary is derived from props the page already has, and **a fact is shown
  once**. Reference: `components/projects/project-overview-tab.tsx`.
- **Actions are the list's**, through the same dialogs and routes: no second form for a write. A write
  answers `back()`, so it returns to this page.
- **A record whose address changes** (a project's stage) is forwarded from the old address to the new one
  by `show`, which is what keeps the user on it after the change.
- **A record that cannot be shown** — another company's, permanently deleted, unknown — redirects to the
  list with a `warning` toast rather than a 404 (`->missing()` on the route). This runs before the
  Inertia middleware, so the handler must re-flash a toast already on its way.
- A **soft-deleted** record opens read-only with its restore and permanent-delete actions.
- **Contacts and other joined data are named field by field** in the details resource, so nothing
  sensitive travels with them.
- A moment shown in the reader's time zone is rendered by the browser only (the SSR pass has another
  zone).

### 8.10 A form modal has three buttons, and each one means something

Every create/edit dialog wears `components/shared/form-dialog-footer.tsx`: **Cancel**, **Save & add
another** (create only — clears the form, stays open), **Save & close**. `hooks/use-form-dialog.ts`
supplies the remount key, the save intent and focus-on-first-error. A dialog that acts on one named
record (password, roles) has no "add another". Reference: `components/admin/user-form-dialog.tsx`.

### 8.11 Nested dialogs

A confirmation raised from inside another dialog closes its parent through `onSuccess`
(`ConfirmActionDialog`). A form and its read-only twin place grouped blocks with `fieldRowSpan()`.

**A second *form* dialog may nest over a first** (owner, 2026-12-26; first: the supplier
Certifications dialog's row form and files dialog, each on top of it). Nothing extra is needed:
`components/ui/dialog.tsx` renders a plain native `<dialog>` and calls `showModal()`/`close()`
directly, with no custom backdrop or z-index layering of its own, so each nested `Dialog` is its own
independent top-layer entry and the browser stacks them correctly — the same reason a nested
*confirmation* already worked (`TenderProductFormDialog`, `TenderDocumentFilesDialog`). A dialog that
fetches its own detail (§8.4) and opens nested writers needs its own way to know "a write just
succeeded, refresh": thread an `onChanged` callback into each nested form's `onSuccess` alongside
`useFormDialog`'s own, and also fire a background `router.reload({ only: [...] })` so the *outer
page's* row (which reads from Inertia props, not the dialog's own fetch) stays in sync once the
dialog closes.

### 8.12 A form dialog lays its fields out in columns

`@utility field-grid` (one column, two from `md`, each ≤ 24rem), `field-wide`, `field-span-2..4` in
`resources/css/app.css`. Two columns is a ceiling, not a target.

## 9. Cross-cutting concerns

### 9.1 RBAC (roles & permissions)

- **The catalogue is code**: `database/seeders/Admin/RolePermissionSeeder::CATALOGUE`. There is no UI
  to create, rename or delete a permission — one no code checks does nothing (owner, 2026-10-26).
  Adding one = catalogue entry + its sentence in `Services/Admin/PermissionDescriptions` (a test
  fails otherwise) + the check that uses it. On a deployed database, ship it in a migration that runs
  the seeder.
- **Roles are rules over the catalogue**: `super-admin` (everything), `admin` (`admin.` and
  `settings.` prefixes), `viewer` (every `.view`, and every `.view-all`, suffix-anchored so neither
  catches the other's sibling action — e.g. `.view` never matches `…view-all`), and one business role
  per ERP module — `project-manager` (`projects.`), `accountant` (`accounting.`), `hr-officer` (`hrm.`)
  (owner, 2026-10-28). **`project-member`** (owner, 2026-12-26) is the narrowest seeded role: exactly
  `projects.management.projects.view`, `projects.management.tasks.report` and
  `projects.management.tender-documents.upload` — the last so that a member made responsible for a
  tender document can upload it, `TenderDocumentUploadGuard` still deciding whose — granted to an
  employee's own sign-in account by an administrator; `Commands\Hrm\EmployeeAccount` still opens that
  account with no role (§5). Its three rules are suffix-anchored on the full resource *and* action
  (`.management.projects.view`, `.management.tasks.report`, `.management.tender-documents.upload`)
  rather than a prefix, for the same anchoring reason. `admin` is the system-administration role and gets no module prefix. Each seeded
  role has a demo account (`DemoUserSeeder`: `admin`, `viewer`, `pm`, `accountant`, `hr`, `member`
  — the last not linked to an `Employee`, so every team-lock guard refuses it; `project-member` is in
  practice granted to a real HRM employee's account) outside production. `SUPER_ADMIN_ONLY` keeps the
  audit log, mail settings, quick login and sent mails from being handed out by rule. `ROLE_EXCLUSIONS` takes named
  permissions back from one role after its rules match: `hr-officer` gets no
  `hrm.designations.{delete,restore,force-delete}`, because a designation is shared by every company
  and an officer works for one (owner, 2026-10-29); `project-manager` likewise gets no
  `projects.settings.tender-types.{delete,restore,force-delete}` or
  `projects.settings.units.{delete,restore,force-delete}`, nor the same three on
  `projects.settings.certification-categories` and `projects.settings.certifications` (owner, 2026-11-02).
- **`super-admin` passes every check** through `Gate::before` in `AppServiceProvider`. Routes and the
  UI check **permissions, never role names**.
- **Authorization = route `permission:` middleware + the commands' own guards. No Policy classes**
  (owner, 2026-10-26; guards moved from services into the commands, owner, 2026-12-14). The guards
  are not gates because `Gate::before` would let a super admin through any gate, and "not yourself" /
  "not the last active super admin" must hold for them too. A guard sentence shared by several
  commands — the four delete verbs of a master table — is a `{Resource}DeletionGuard` class beside
  them, injected by each, so the sentence is written once and no command can be reached without it
  ([§9.14](#914-master-data-and-deletion-guards)). `TenderDocumentUploadGuard` (and `TenderProductGuard::teamBlocker()` for the tender product list: the
  manager or any team member) is the same idea for a
  *who* rule: holding `projects.management.tender-documents.upload` is not enough, the actor must also be
  the document's responsible member or the project's manager (an account matched to the team through
  `employees.user_id`). **A super admin passes it** (owner, 2026-12-23: the first answer had it bind a
  super admin too and was reversed), so it is the one guard that does *not* bind a super admin; the
  Upcoming-only guard beside it still does.
- **Only a super admin changes a super admin's account** (owner, 2026-12-26):
  `UserGuards::refuseProtected()` sits in front of every user write (edit, password, delete, restore,
  force delete, companies), and `Hrm\EmployeeAccountGuard` applies it to an employee write that would
  open, close or re-copy that account. A permission alone must never be a way to sign in as one.
- Shared to the frontend as `auth.permissions` (names, or `['*']` for a super admin); read with
  `useCan()` from `hooks/use-can.ts`.
- The morph map is **enforced** (`Relation::enforceMorphMap(AppServiceProvider::MORPH_MAP)`), so
  `model_has_roles.model_type` stores `user`, and adding an audited model means adding its alias.

### 9.2 Authentication & password policy

- Fortify, `resetPasswords()` only. **One `login` field** resolved by `Fortify::authenticateUsing()`
  in `FortifyServiceProvider`: email or username, case-insensitive (both stored lowercased by `User`
  mutators *and* normalised before validation in `ProfileValidationRules::prepareForValidation()`).
- A deactivated account is refused with its own message **only after the password matched**; trashed
  users never match. `EnsureUserIsActive` signs out a user deactivated mid-session.
- **Every route group a signed-in user writes a password from carries `auth.session`**, settings
  included: without it the next module page sees a stale hash and signs them out. A new password must
  differ from the current one. Asking for a reset link answers the same for an unknown address as for a
  known one (owner, 2026-12-26).
- `Fortify::confirmPasswordsUsing()` is set because the default re-runs the guard with the virtual
  `login` field.
- **Password policy** is `config/auth.php → password_policy`, the same in every environment, applied
  by `AppServiceProvider::passwordPolicy()` and shared as `passwordPolicy` for the live checklist
  (`components/shared/password-policy-checklist.tsx`). Tests fake Have I Been Pwned suite-wide.
- `StampLastLogin` records `last_login_at` / `last_login_ip` quietly (no audit row, no actor stamp).
- **A password someone else set is temporary** (owner, 2026-10-29). `users.must_change_password` is
  set by `CreateUserCommand` (Admin → Users and an HRM employee's account) and by
  `ResetUserPasswordCommand` unless the actor reset their own; `EnsurePasswordIsChanged` (web group, after
  `EnsureUserIsActive`) then sends every request to Settings → Security, marking the session's
  password as confirmed so the page does not ask twice, until `SecurityController::update()` clears
  the flag. Sign-out, the bell and the help panel stay reachable.

### 9.3 Audit logging

- `owen-it/laravel-auditing`, implementation `Models\Admin\AuditLog`, table `audit_logs`, kept
  forever, not queued, **console writes are not audited** (`audit.console = false`).
- A model opts in with `implements App\Contracts\Auditable` + `use App\Concerns\Audited` and a morph
  alias. `Audited` stamps `actor_name` / `actor_username` at write time (so a deleted user's history
  stays readable) and always excludes `inserted_by` / `last_updated_by`.
- **A permanent delete writes one entry**: the command's `force-deleted`. `Concerns\Audited` drops the
  model's own `deleted` event while it is force-deleting.
- **Secrets are excluded per model** (`$auditExclude`): strict mode is off, so `$hidden` is not
  honoured. `User` excludes `password`, `remember_token`, and the sign-in stamps.
- **`Services\Admin\AuditRecorder` is the only writer** for what Eloquent cannot see: role and
  permission pivot changes, password resets, force deletes, mails, sign-in/out/failure
  (`Listeners/Admin/Record*`). `recordChange()` writes nothing for a no-op. Event names are
  `Enums\Admin\AuditEvent`.
- **A record that is part of another is audited on its parent** (owner, 2026-12-23): a project's team
  members are not `Audited` models — `AddProjectMembersCommand` and its two siblings write one
  `members-changed` entry through `AuditRecorder` on the *project*, naming who was added, re-roled or
  removed, so the project's History button shows the whole team story even after a row is gone. A
  project's **tender documents and their files** are the same: `tender-documents-changed` entries on the
  project name each add, edit (before and after), removal and file upload or removal. A project's **tender
  products** are the same: `tender-products-changed` entries name each line added, edited (before and
  after) or removed. A **supplier's held certifications and their files** are the same (owner,
  2026-12-26): `SupplierCertification` / `SupplierCertificationFile` are not `Audited` models; every
  add, edit (before and after), removal, file upload and file removal writes one
  `certifications-changed` entry on the *supplier*.
- **Audit records a read** (owner, 2026-12-23, extended 2026-12-26): opening a tender document's file
  in the viewer and downloading it write `tender-document-viewed` / `tender-document-downloaded` on
  the project (`RecordTenderDocumentFileAccessCommand`), because tender papers are confidential. **The
  second** such read is a supplier's held certificate: `supplier-certificate-viewed` /
  `supplier-certificate-downloaded` on the *supplier*
  (`RecordSupplierCertificateAccessCommand`, owner, 2026-12-26), for the same reason. These two are the
  only reads the application audits; nothing else may add one without the owner's word.
- The viewer (Admin → Audit Log) is super-admin only by default; its model-type filter is the morph
  map.

### 9.3.1 Active/inactive status

`Enums\RecordStatus` (`'A'`/`'I'`) via `Concerns\HasStatus` (cast, `active()` / `inactive()` scopes,
`isActive()`). **Status is not deletion**: an inactive user cannot sign in but keeps their account;
deleting is a separate, soft, restorable verb.

### 9.4 Mail

- **The mail server lives in the database** (`mail_settings`, one row, password encrypted with
  APP_KEY), edited on Admin → Application Settings → Mail Server. The default mailer is `database`,
  built by `MailSettingService::transport()` on first use and purged after every save; "Log only"
  writes to `storage/logs/mail.log`. Outside tests `MAIL_MAILER` only seeds the row once.
- **Every sent mail is logged** (`sent_mails`) by `Listeners\Admin\RecordSentMail`; a `password` in
  the mail's view data is masked in the stored copy. Credential mails (`UserWelcomeMail`,
  `UserPasswordResetMail`) are queued on the **`mail`** queue and `ShouldBeEncrypted`.

### 9.5 Shared props

`HandleInertiaRequests::share()`: `name`, `branding` (always: `{logo, favicon}` URLs of the images
uploaded on Application Settings → Branding, `null` for the default; cached by
`BrandingService::urls()`), `auth` (always: `user`, `permissions`), `sidebarOpen`, `sidebarWidth`
(the width the user dragged the sidebar to, in pixels, or `null` for the 16rem default — §8.3),
`collapsedNavGroups`, `theme`, `passwordPolicy`, `notifications` (always: `unread_count`),
`broadcasting` (Reverb key/host/port/scheme or `null`), `training` (always: `{key, title_en,
title_bn, status}` of the guide covering this route, or `null` — the guide body itself is fetched
from `training.panel` only when the **?** dialog opens). **A prop that affects rendering after a
partial reload must be `Inertia::always()`.**

**Bangla text** renders in **Nikosh**, self-hosted at `resources/fonts/nikosh.woff2` and second in
`--font-sans`, limited by `unicode-range` to the Bengali block so English stays Instrument Sans and a
page with no Bangla never downloads it (owner, 2026-10-27). The file is compozit's repaired copy: the
widely circulated TTF has a `name` table Chrome's font sanitiser rejects. **It is referenced by a
relative URL so Vite owns it** (served in dev, fingerprinted into `public/build`): compozit's
`public/fonts/` + absolute `/fonts/…` resolves against the Vite dev server, which 404s, and dev
silently fell back to the system font (found 2026-10-27).

**Theme:** `App\Enums\Theme` (35 daisyUI themes + `system`). `users.theme` is authoritative;
`HandleAppearance` re-plants the unencrypted `theme` cookie on every authenticated request so guest
screens on the same host match, and the root template sets `data-theme` before first paint.
`ThemeSync` repaints when the server disagrees.

### 9.6 Users: lifecycle and avatars

Admin-created only. Soft delete keeps the username and email reserved (unique indexes include trashed
rows); force delete records who the user was first and removes the avatar. Avatars are jpg/png/webp
≤ 2 MB on the `public` disk at `avatars/{uuid}.{ext}` (needs `php artisan storage:link`); the old
file is deleted on replace; no avatar → initials. `User::avatar_url` is appended.

**Uploaded images are raster only** (owner, 2026-10-28): avatars, the logo and the favicon accept no
SVG, because an SVG served from our `public` disk and opened directly runs its scripts on this domain.
The logo and favicon (Application Settings → Branding) live at `branding/{uuid}.{ext}` on the same
disk; `components/app-logo-icon.tsx` draws the uploaded logo, or the theme-following placeholder mark
when there is none, and `app.blade.php` links the uploaded favicon (falling back to the logo, then to
`public/favicon.*`).

### 9.7 Notifications & broadcasting

- Database notifications + the bell (`components/notifications/notification-bell.tsx`). A
  notification's data is generic — `title`, `body`, `url`, `tone` — so the bell needs nothing per type.
- Live push: Reverb, private channel `App.Models.User.{id}` (`routes/channels.php`). The Echo client
  (`lib/echo.ts`) is configured **at runtime from the `broadcasting` prop**, not from `VITE_*`, so
  moving Reverb needs no rebuild. It is also **loaded lazily** (`import('@laravel/echo-react')` once a
  connection is wanted), so guest pages and installations without Reverb never download Echo or
  pusher-js (owner, 2026-12-22). A push reloads only `notifications` and shows a toast.
- `AccountChanged` tells a user when an administrator changes their roles or resets their password —
  best effort, never undoing the change.
- **Tender documents notify the people responsible** (owner, 2026-12-23), through
  `Services\ProjectManagement\TenderDocumentNotifier`: `TenderDocumentAssigned` when a document is made
  someone's responsibility, and a **daily reminder** (`TenderDocumentDeadlineReminder`) for a document
  that still has no file — three days before its deadline, on the day, then every day overdue — to the
  responsible member and the project's manager, each only through an employee with an *active* sign-in
  account. The reminder is `tender-documents:send-reminders`, **the application's first scheduled task**:
  `Schedule::command(…)->dailyAt('09:00')` in `routes/console.php`, so a deployment must run
  `php artisan schedule:run` every minute (`documentation/setup-and-deployment.md`). Add another
  schedule there, and name it here.
- **Tender products notify the project manager** (owner, 2026-12-23), through
  `Services\ProjectManagement\TenderProductNotifier`: a `TenderProductChanged` notice (add, edit or removal)
  whenever someone **other than the manager** changes the list — only through an employee with an *active*
  sign-in account, best effort. No reminder, no schedule. Document and product notices link to their own tab
  of the details page (`?tab=documents`, `?tab=products`, owner, 2026-12-24).
- **Tasks notify everyone they touch** (owner, 2026-12-26), through `Services\ProjectManagement\ProjectTaskNotifier`:
  the assignee when assigned or reassigned, the manager when a report is submitted, the assignee when it is
  reviewed (accepted or returned) — each skipping the actor themselves — and a **daily reminder**
  (`ProjectTaskDeadlineReminder`) to the assignee *and* the manager for a task still not `completed`, three
  days before its deadline, on the day, then every day overdue, each only through an employee with an
  *active* sign-in account, best effort. The reminder is `project-tasks:send-reminders`, the application's
  **second** scheduled task: `Schedule::command(…)->dailyAt('09:00')` beside the tender-document one in
  `routes/console.php`. Task notices link to the details page's Tasks tab (`?tab=tasks`).
- Development ports: Reverb listens on **6001** (`REVERB_SERVER_PORT`); 8080 is Laragon's Apache.

### 9.8 The enum registry

`App\Enums\EnumRegistry::CLASSES` lists every enum (hand-maintained); `EnumRegistryTest` scans
`app/Enums/` and fails on a missing one and on a stale `lib/enums.ts`. Run `php artisan enums:sync`
after changing an enum. **Admin → Enums** shows the registry to people (`documentation/admin.md`
§3.4), and takes each enum's purpose from the first paragraph of its class docblock — so that
paragraph is user-visible copy.

### 9.9 Development quick login

One-click sign-in buttons on `/login` for the seeded super admin and demo accounts. **Two locks:** the
switch on Application Settings → Quick Login *and* `APP_ENV` local/testing — production never renders
them (owner, 2026-10-26). The buttons submit the real login form.

### 9.10 Multi-company

*(owner, 2026-10-28; built 2026-10-29)* One installation serves one organization's companies — one or several.
**Every Projects, Accounting and HRM record carries its company**, and each company has its own
ledger, fiscal years and payroll. **The exceptions are HRM → Designations** (owner, 2026-10-29), **Projects
→ Tender Types, Projects → Settings → Supplier Categories, Projects → Settings → Units of Measure, Projects → Settings → Certification
Categories and Projects → Settings → Certifications** (owner, 2026-11-02): group-wide lists with no `company_id`
— the same job titles, the same procurement methods, the same supplier classes, the same units, the
same standards, for every company — in the master-crud *global* shape
(restorable, unique across the table, no `BelongsToCompany`, no no-company panel). Add another
group-wide table only on the owner's word, and name it here. The company dimension is set up before the first ERP table so that
no table needs a later migration to add it. Reference:
[`documentation/admin.md` §10](documentation/admin.md#10-companies).

- **The Company master** is Admin's (`Models/Admin/Company`, Admin → Companies): name and short code,
  each unique across every company **soft-deleted ones included**, status, restorable. Deactivating
  is the normal way to retire one; `CompanyDeletionGuard` refuses a delete while any
  record belongs to it ([§9.14](#914-master-data-and-deletion-guards)).
- **User ↔ company access** is the `company_user` pivot, granted on the user's Companies dialog
  (`admin.users.assign-companies`, audited as `companies-changed`; nobody re-grants their own). **A
  super admin needs no grant** and may work in any active company (owner, 2026-10-29).
- **One selected company at a time**, chosen in the header switcher and remembered in
  `users.selected_company_id` across sessions and devices. **`Services/Admin/SelectedCompany` is the
  only place that answers "which company?"**: it checks the remembered choice against the user's
  *usable* companies (active, undeleted, granted) on every request, clears it when it stops being
  usable, and picks the company automatically when exactly one is usable.
- **Server-side scope.** A company-scoped model uses `Concerns\BelongsToCompany`: a `company` global
  scope confines every read (lists, options, route-model binding — another company's row is a 404)
  whenever someone is signed in, and the selected company is stamped on create. `company_id` is never
  fillable and never a form field, so a browser-sent value is ignored, not validated. Console code has
  no actor and is not scoped. A guard that counts rows drops the scope
  (`withoutGlobalScope('company')` / `withoutGlobalScopes()`).
- **No company is a state, not an error.** An ERP page receives `company: null` and draws
  `components/shared/no-company-panel.tsx` in place of its table (promoted from `hrm/` when Projects
  → Clients became its second module's user, §6.5), hiding create and import; Admin and Settings are unaffected. The switcher is
  `components/company-switcher.tsx`, in the app header.
- **Uniqueness is per company** and `Rule::unique` does not know it: the rule names the company
  itself. Master tables compare names and codes ignoring case and keep a deleted row's values
  reserved — `Concerns\MasterDataValidationRules` (owner, 2026-10-29).

`hrm/departments` is the reference company-scoped surface.

### 9.11 Approvals (planned)

*(owner, 2026-10-28)* Vouchers, invoices, timesheets, leave and payroll runs all need approval.
**Each module implements it the same way; there is no generic workflow engine:**

- A status enum: draft → submitted → approved or rejected (plus whatever states follow, such as
  posted or invoiced).
- An `{module}.{resource}.approve` permission, separate from `create`/`update`.
- A guard in the approving command (a `{Resource}ApprovalGuard` where several commands share it):
  no approving your own record, and no editing once approved.
  It is a guard and not a gate, so it binds a super admin too ([§9.1](#91-rbac-roles--permissions)).

Multi-level approval (by amount, by department) is deferred until a module truly needs it.

### 9.12 Posting to the ledger (planned)

*(owner, 2026-10-28)* Only Accounting writes the ledger. A module whose work has a financial effect
(HRM payroll, later Projects cost) creates a **draft voucher** linked back to its source record. It
reaches the ledger only when an accountant approves it, and **the source record is locked once its
voucher is posted**. Billing works the same way in the other direction: Projects raises a *billing
request*, and Accounting turns it into a sales invoice.

### 9.13 Spreadsheet imports

*(ported from compozit; owner, 2026-10-28)* One module-less engine, `app/Services/Imports/`, turns an
uploaded `.xlsx`/`.xls` into rows of any master table: **upload → map → confirm**. A table opts in
with one `{Model}ImportBlueprint` (in `Services/{Module}/` — **a blueprint stays a service**: it is the
engine's plug-in, not a use case, and it writes through the table's **repository**, never a command,
because an imported row has no guard a form row does not already have) registered in
`ImportRegistry::BLUEPRINTS`, a
`{Model}ImportController extends Imports\SheetImportController` (a key, a list route, a three-line
`store()`), its own upload request, and its routes. No importer writes its own dialog: the list page
renders `components/shared/sheet-import-dialog.tsx` and `pending-import-banner.tsx`.

- **Every worksheet is read; row 1 of each tab is that tab's header.** A tab with no header row or no
  data is skipped with a warning; two identical headers, or a tab past the column cap, refuse the
  file. Each tab is **mapped separately** by the uploader, and the posted map is keyed by the
  workbook's own worksheet index (`map[index][field]`).
- **Confirming is all-or-nothing across every selected tab**, in one transaction: one bad row refuses
  the file and the import stays `pending` for another try. In-file duplicates are detected across tabs.
  The one exception is a blueprint implementing **`ImportRowWriter`**: it reviews first (a dry run),
  writes the good rows itself and reports the rest, with a downloadable workbook of the rejects.
- **The one blueprint that writes through commands is `Hrm\EmployeeImportBlueprint`** (owner to
  confirm): an imported employee row can close a sign-in account, so it needs `EmployeeAccount`'s
  reconcile and `EmployeeAccountGuard`, which the repository does not carry. Every other blueprint
  writes through its table's repository.
- **Existing rows are found with one query, written with `upsert()`** in chunks — so the engine stamps
  `inserted_by` / `last_updated_by` itself and suppresses per-row audits (`withoutAuditing()`, declared
  on `App\Contracts\Auditable` for that reason). **The audit records the decision, not the rows**:
  `sheet-import` `created` (staged), `updated` (confirmed with its `column_map`, or cancelled).
- **Only the uploader confirms**; anyone with the importer's permission may cancel a pending import.
  Both guards live in `ImportConfirmRequest::authorize()` / the controller, and both answer 404.
- **Each importer has its own `{module}.{resource}.import` permission** — writing a thousand rows from
  a file is a different decision from creating one on a form. Routes, declared **before** the resource
  route so `import` is not captured as `{x}`: `POST {x}/import` (`.import.store`),
  `POST {x}/imports/{sheetImport}/confirm`, `DELETE {x}/imports/{sheetImport}`, `GET {x}/import/template`,
  and for a row writer `POST …/review` and `GET …/rejects`. The two GET routes are not screens and go
  in `config/training.php → ignore_routes`.
- **Company:** `sheet_imports.company_id` is nullable and deliberately has **no foreign key** — an
  import row is a log of what happened, and the engine's own tests stage against fixture companies
  that do not exist ([§9.10](#910-multi-company)). A blueprint answering `isCompanyScoped()` gets
  `company_id` in its uniqueness check, its written rows and its upsert key; its controller resolves
  the **selected** company in `companyIdFor()` — never from the request body — and staging refuses
  without one. A staged file keeps the company it was uploaded for, so its controller refuses review
  and confirm while the uploader works in another (`Hrm\DepartmentImportController`). A second
  scope (`scopeField()`) is generic.
- **Limits:** rows (workbook-wide), columns (per tab) and worksheets are read from the `import_limits`
  row (Admin → Application Settings → Import Limits, super-admin only), falling back to
  `config/sheet-import.php`; `max_file_size_kb` stays in config because PHP's upload limit bounds it.
  Uploads are kept on the `local` disk under `sheet-imports/`.
- **The reference importer is HRM → Departments** (`Services/Hrm/DepartmentImportBlueprint`, a
  company-scoped row writer that matches a row on its code **or** its name). The engine itself is
  proved in `tests/Feature/Imports/` against fixture importers in `tests/Fixtures/Imports/`.

### 9.14 Master data and deletion guards

*(owner, 2026-10-28)* A **master table** is reference data other records point at — companies,
departments, designations, clients, suppliers, the chart of accounts. Each belongs to the module that owns its
subject ([§5](#5-module-registry)); there is no shared "master data" module. The `master-crud` skill
builds them.

**A foreign key into master data owes a guard, and it is always the same pair:**

- `restrictOnDelete()` on the foreign key, so the database refuses the delete whatever happens above
  it; **and**
- a clause in the referenced table's `{Resource}DeletionGuard::blocker(): ?string`, returning a
  sentence that names what still uses the row ("Used by 3 employees. Move them first.") — so a person
  is told which table to go and fix, as a `warning` toast, instead of being shown a constraint error.
  The delete, permanent-delete and two bulk commands all inject that guard (owner, 2026-12-14; it was
  `{Resource}Service::deletionBlocker()` before). **Projects is the newest referencing table**
  (owner, 2026-12-22): `ClientDeletionGuard`, `TenderTypeDeletionGuard` and `Hrm\EmployeeDeletionGuard`
  (a project's manager, counted through `ProjectRepository`, and — since 2026-12-23 — an **actively**
  on a project's team, counted through `ProjectMemberRepository::countForEmployee()`; it sits beside
  `EmployeeAccountGuard`, which protects the sign-in account) each count with every scope removed, and
  `CompanyDeletionGuard` has a projects clause first. **A deactivated membership does not block the
  employee's own deletion** (owner, 2026-12-26 — a member is deactivated, never deleted, see below, so
  `countForEmployee()` counts only active rows; a task naming the employee still protects them, through
  `project_tasks.assignee_employee_id`'s own `restrictOnDelete()`, independently of team membership).
  **A project member is itself referenced** (2026-12-23): a tender document names its responsible
  member and a task names its assignee, so `DeactivateProjectMemberCommand` carries the clause
  ("Choose who takes over 2 open tasks and 1 tender document.", counted through `ProjectTaskRepository`
  and `TenderDocumentRepository`) and **requires a successor** rather than refusing outright — both
  transfer to them in the same write. This is the one guard that lives in a command and not in a
  `{Resource}DeletionGuard`, because a member has no master table of its own; `restrictOnDelete()`
  underneath is moot since a member row is never deleted at all any more. **A tender product line
  references a product and a unit** (2026-12-23), so
  `ProductDeletionGuard` and `UnitDeletionGuard` ("Used on 3 tender products. Remove them first.", counted
  through `TenderProductRepository`) sit in front of the four delete verbs of each, with `restrictOnDelete()`
  underneath — Product and Unit no longer ship without a guard. **A supplier names a country and may
  hold a certification** (2026-12-26 — Suppliers' first referencing columns into group-wide master
  data): `CountryDeletionGuard` ("One supplier belongs to this country...", counted through
  `SupplierRepository::countInCountry()`) and `CertificationDeletionGuard` ("Held by one supplier...",
  counted through `SupplierCertificationRepository::countForCertification()`) sit in front of the
  single-row delete and permanent-delete commands of each — **not** the bulk commands, which delegate
  to those two and inherit the guard transitively, needing no guard parameter of their own. Country
  and Certification each had a "nothing references the table yet" docblock on their delete commands
  before this; both are rewritten.

The guard counts through the *referencing* table's repository (`EmployeeRepository::countInDepartment()`),
which counts with every global scope removed and deleted rows included: whether a row is in use is a
question about the database, not about what the actor can see, and a hidden row blocks the delete just
as hard. A child
that is *part of* its parent (a parent's code rows) cascades instead and owes no guard. A table that
nothing references yet ships **without** a guard class at all, and its delete command says so in its
docblock — a blocker that can only return `null` reads as a guard while guarding nothing. Guards live
beside the commands, never in a policy ([§9.1](#91-rbac-roles--permissions)).

**Master tables ship empty** — rows arrive by import or by hand — **except Admin → Countries,
Projects → Settings → Units of Measure and Projects → Settings → Certifications with their categories** (owner,
2026-11-02): standard lists every installation needs, so `CountrySeeder` inserts the ISO 3166-1
countries, `ProjectManagement\UnitSeeder` 27 common units (pieces, kilograms, square metres, hours…),
and `CertificationCategorySeeder` then `CertificationSeeder` 16 categories and the common ISO,
garment, electrical, steel, pipe, machinery, radar and BSTI standards — all called from
`DatabaseSeeder` and all built the same way. Each is idempotent and only *adds*: a row whose codes or name are already taken, a deleted row
included, is skipped, so an admin's edits are never overwritten; a row deleted *permanently* comes back
on the next seed. Countries are group-wide like
HRM → Designations, but they are Admin's, not an ERP record, so they are not among §9.10's ERP
exceptions.

**Projects → Settings → Product Categories is the one seeded master kept per company** (owner, 2026-11-03). A
seeder cannot know a company that does not exist yet, so the starter set
(`AddProductCategoryStarterSetCommand::STARTER`) is written **when a company is created** —
`CreateCompanyCommand`, in the same
transaction, audited as the creator's — and `ProductCategorySeeder` only back-fills companies that
already exist. Both go through `AddProductCategoryStarterSetCommand`, additive and idempotent per
company as above. The categories then block the company's deletion like any company-scoped row, so a
company made on screen is deleted only after its categories are permanently deleted — the owner's
choice over removing them with it. Add another seeded master only on the owner's word, and name it
here.

**Demo data is not a seeded master** (owner, 2026-12-22). `ProjectManagement\DemoProjectDataSeeder`
fills the Projects → Settings lists (supplier categories, tender types, and per company the
starter categories, clients, products, suppliers, verification items) and the six Management → Projects
stage lists (three projects each, managed by the company's active employees; none where a company has
none) with invented, organization-neutral rows, so developers can try the screens. `DatabaseSeeder` calls it only outside production, beside
`DemoUserSeeder`; it is idempotent and additive like the seeded masters, inserts with an explicit
`company_id` (the seeder runs without model events), and is a console write, so unaudited. A table is
not "seeded" in the sense above because this seeder fills it. **`TenderDocumentSeeder`** (owner,
2026-12-23) is the same kind of demo data kept apart so it can be run alone: it adds a file-less
tender checklist to every Upcoming project that has none, existing ones included.
**`TenderProductSeeder`** (2026-12-23) likewise gives every Upcoming project with no tender product two to four
lines from its own company's products and the seeded units.

## 10. Adding a feature to an existing module

1. Migration (`php artisan make:migration`), with `inserted_by`/`last_updated_by` and `status` where
   they apply ([§6.3](#63-database)).
2. Model in `Models/{Module}/`: `Audited` + `Auditable`, `HasStatus`, `Listable` + `FILTERABLE`/
   `SORTABLE`, `SoftDeletes` if restorable, `#[ObservedBy(ActorObserver::class)]`.
3. Morph alias in `AppServiceProvider::MORPH_MAP`.
4. Permissions in `RolePermissionSeeder::CATALOGUE` + sentences in `PermissionDescriptions`.
5. Enums registered in `EnumRegistry`; `php artisan enums:sync`.
6. Requests: `{Resource}IndexRequest extends ListRequest`, a store/update request with `toData()`,
   and its `Data/{Module}/{Resource}Data` DTO.
7. Repository interface + `Eloquent…` class in `Repositories/{Module}/`, bound in
   `RepositoryServiceProvider::$bindings`.
8. Commands in `Commands/{Module}/` — one per write, each returning `CommandResult`; a
   `{Resource}DeletionGuard` if anything references the table; pivot changes through `AuditRecorder`;
   bulk verbs loop the single-row command with `Concerns\WritesRowByRow`.
9. `Http/Resources/{Module}/{Resource}Resource` and the queries in `Queries/{Module}/`.
10. Controller: `index` renders the list query with
    `sortable`/`filterable`/`perPageOptions`/`filters`; writes call a command and answer through
    `Concerns\RespondsWithCommandResult`.
11. Routes in the module's route file with `permission:` middleware per action.
12. Page `pages/{module}/{resource}/index.tsx` + form dialog with `FormDialogFooter`.
13. Sidebar link gated by `useCan`.
14. Tests: feature tests over HTTP (access, list, each write, each guard, audit) in
    `tests/Feature/{Module}/`; each guard again against mocked repositories in
    `tests/Unit/Commands/{Module}/`; the repository against the database in
    `tests/Feature/Repositories/{Module}/`.
15. **Training entry**: every new GET screen gets an entry in `config/training.php`, `status =>
    'pending'` until its guide is written; a GET route that is not a screen (JSON, a file, a redirect)
    goes in `ignore_routes`. `TrainingGapsTest` fails the suite otherwise — except for a
    `Route::inertia()` screen, which the gate cannot see and must be remembered by hand. **Write the
    guide and its screenshots in the same change** ([`documentation/training.md`](documentation/training.md) §7–§8).
16. Update `documentation/{module}.md` **in the same change**; update this file only if a convention
    changed.

**Every development change carries its documentation** (owner, 2026-10-29). Not only a new feature:
any change to what a screen shows or does — a field, button, message, rule, permission, guard —
updates, in the same change, **the module's `documentation/{module}.md`** and **the guide of every
screen it touches** (both languages, screenshots recaptured when the picture changed), and a change
that alters another module's behaviour (a new deletion guard, a shared rule) updates that module's
doc and guides too. "In the next change" is not allowed. Enforced by the `docs-sync` hook
([§12](#12-keeping-this-file-in-sync)).

Two Claude skills walk this path (owner, 2026-10-28): **`master-crud`** for a master table in an ERP
module — shape, company scoping, spreadsheet import and the deletion guards of
[§9.14](#914-master-data-and-deletion-guards) — and **`admin-crud`** for an Admin system surface
(users, roles and the like).

## 11. Adding a new module

1. Pick the name (PascalCase namespace, kebab-case URL/permission prefix).
2. `routes/{module}.php`, required from `routes/web.php`, with the module prefix and name prefix.
3. Layer folders as files appear: `Http/Controllers/{Module}`, `Http/Requests/{Module}`,
   `Http/Resources/{Module}`, `Commands/{Module}`, `Queries/{Module}`, `Repositories/{Module}`,
   `Data/{Module}`, `Models/{Module}`, `Services/{Module}` (infrastructure only),
   `pages/{module}`, `components/{module}`, `tests/Feature/{Module}`,
   `tests/Unit/Commands/{Module}`, `tests/Feature/Repositories/{Module}`.
4. Its module help in `PermissionDescriptions::MODULES`, its role rules in `RolePermissionSeeder`.
5. A sidebar group in `app-sidebar.tsx`.
6. Each screen registered in `config/training.php` (`pending` is enough), with a section for the
   module in `training.sections` if it needs one.
7. A row in [§5](#5-module-registry) and the tree in [§3](#3-top-level-layout);
   `documentation/{module}.md`, and the module's row in `MODULE_DOCS` of
   `.claude/hooks/docs-sync.mjs` ([§12](#12-keeping-this-file-in-sync)).

## 12. Keeping this file in sync

Edit this file **in the same change** when:

| Change | Section |
| --- | --- |
| Module added, renamed, removed, or its status changes | §5, §3, §11 |
| Top-level or module directory created/removed | §3 |
| Route file added, prefix or naming changed | §5, §6.2 |
| Naming/placement convention established or altered | §6 |
| Cross-cutting mechanism chosen or changed (RBAC, audit, mail, theme, notifications) | §9 |
| A module's named sections change (the §6.2 allow-list: `settings`, `management`) | §6.2, §5, §8.3 |
| The way agents are split across a change, or the orchestrator-only file list | §16 |
| Architecture-shaping dependency added, removed or upgraded | §2 |
| Layout resolution in `app.tsx` changes | §8.1 |
| A UI standard changes (lists, dialogs, toasts, forms) | §8 |
| The command/query/repository shape changes, or a new layer folder appears | §3, §4, §6.1, §7 |

A PostToolUse hook (`.claude/hooks/architecture-sync.mjs`) nudges when a structural file (route
files, `app.tsx`, `composer.json`/`package.json`, `bootstrap/app.php`/`providers.php`) changes while
this file has no pending edits, or when a file lands in a module folder this file never mentions.

**Module docs and training guides** are held to [§10](#10-adding-a-feature-to-an-existing-module)'s
"every change carries its documentation" by `.claude/hooks/docs-sync.mjs` (owner, 2026-10-29). It
reads the uncommitted working tree and maps each changed file to its module through the layer
folders (`Controllers/Hrm/`, `pages/hrm/`, `routes/hrm.php`, …): a module whose code changed while
`documentation/{module}.md` did not — or whose **screens** (pages, module components, controllers,
requests) changed while neither its guides folder nor `config/training.php` did — is named. As a
PostToolUse hook it nudges once per module per session; as a **Stop** hook it refuses to end the
turn until the docs are touched, or until the agent says plainly why the change is not user-visible
(it lets the second stop through). Both hooks match Serena's editing tools as well as Write/Edit.
Module map: `Admin`→`admin.md`, `Settings`→`settings.md`, `Training`→`training.md`,
`Hrm`→`hrm.md`, `ProjectManagement`/`projects`→`projects.md`, `Accounting`→`accounting.md`; a new
module adds its row to `MODULE_DOCS` in the hook ([§11](#11-adding-a-new-module)).

## 13. Commands

| Command | Does |
| --- | --- |
| `composer setup` | install, key, migrate, build |
| `composer dev` → `php artisan dev` | server, default queue, logs, Vite, **mail queue**, scheduler, **Reverb** (registered in `AppServiceProvider::configureDevCommands()` / by Reverb) |
| `php artisan migrate:fresh --seed` | roles + permissions, the super admin (`SUPER_ADMIN_*`), demo `admin`/`viewer` outside production |
| `php artisan test --compact` | the Pest suite |
| `php artisan test -c phpunit.browser.xml` | browser tests (after `npm run build`) |
| `composer ci:check` | ESLint, Prettier, `tsc`, `npm audit --omit=dev`, Pint, PHPStan L7, Pest |
| `php artisan tender-documents:send-reminders` | the daily tender-document reminder; scheduled at 09:00 by `routes/console.php` ([§9.7](#97-notifications--broadcasting)) |
| `php artisan project-tasks:send-reminders` | the daily task-deadline reminder; scheduled at 09:00 beside it ([§9.7](#97-notifications--broadcasting)) |
| `php artisan enums:sync` | regenerate `lib/enums.ts` |
| `php artisan wayfinder:generate --with-form` | regenerate Wayfinder output |
| `php artisan training:gaps` | list every screen, guide, screenshot or translation the manual is missing (always exits 0; the gate is `TrainingGapsTest`) |
| `composer training:screens` | build, then recapture every guide screenshot (`TRAINING_SCREENS=1`, group `training-screens`) |

### 13.1 The suite never touches the development database

`tests/Pest.php` deletes a cached config/route file before boot (a cached config makes
`phpunit.xml` inert and the suite would `migrate:fresh` the MySQL database), and
`TestCase::createApplication()` refuses any connection that is not SQLite `:memory:` or a `.sqlite`
file under `database/` *(from compozit, where it happened twice)*. The same file deletes a **stale
`public/hot`** (owner, 2026-12-23): `composer dev` leaves it behind when Vite stops, and while it exists
every page loads its scripts from the dead dev server, so every browser test renders blank and times out.
It is removed only when nothing answers at the address it names, so a running dev server keeps its file.

### 13.2 Browser tests

`tests/Browser/` with `pestphp/pest-plugin-browser`, run through `phpunit.browser.xml` (file-backed
SQLite, file sessions). The suite holds only what a feature test cannot see — the shared standards,
each proved once on one surface: `FormDialogStandardTest` (§8.10, on roles), `ListRefreshTest` (§8.6
refresh triggers, on roles), `AppearanceThemeTest` (§9.5 theme persistence and `ThemeSync`),
`Training/TrainingHelpDialogTest` (the **?** dialog, the language toggle, the manual's search).
`Training/CaptureScreenshotsTest` is not a test of behaviour: the screenshot recipes, skipped unless
`TRAINING_SCREENS=1`. Its
Chromium must match the installed `playwright` package — `npx playwright install chromium` after an
npm update, or every test fails with "Playwright is outdated". The Playwright MCP server is used for
manual verification ([CLAUDE.md](CLAUDE.md)).

## 14. Module reference documentation

`documentation/` holds one reference per module (`admin.md`, `settings.md`, `training.md`, and the
planned `projects.md`, `accounting.md`, `hrm.md`, which hold agreed scope until code lands) plus
`frontend.md` (UI standards and the component catalogue) and `setup-and-deployment.md`. **This file
answers "where does it go and what is it called"; a module doc answers "what does it do and why".** A
module doc links here rather than repeating it. Module docs and the screens' training guides are
updated in the same change as the code they describe ([§10](#10-adding-a-feature-to-an-existing-module),
[§12](#12-keeping-this-file-in-sync)).

## 15. Deployment

**TBD** — Nexora's deployment architecture will differ from compozit's `deploy/` supervisor and has
not been chosen (owner, 2026-10-26). The processes a deployment must run are listed in
[`documentation/setup-and-deployment.md`](documentation/setup-and-deployment.md).

## 16. Parallel agent work

*(owner, 2026-12-22)* A change that spans many layers may be split across sub-agents to finish
sooner. This section is the playbook, so the split is the same every time. **A split is worth it only
when the shape is already decided** — the names, the columns, the permissions — and the pieces share no
file. A structural or convention change (like adding a section, §6.2) is serial work; do not fan it out.

**1. Fan out read-only first.** `Explore` agents gather facts — where a pattern lives, every caller of
a symbol, what a sibling screen does — and report conclusions, not file dumps. They write nothing.
Run independent searches in one turn.

**2. The orchestrator owns the shared files.** Only the orchestrating agent writes these, and never two
agents at once, because every new surface registers in them:

| File | Why it is shared |
| --- | --- |
| `ARCHITECTURE.md` and `documentation/{module}.md` | one voice; the sync hooks read them |
| `database/seeders/Admin/RolePermissionSeeder.php` (`CATALOGUE`) and `Services/Admin/PermissionDescriptions.php` | every permission, in one catalogue |
| `Enums/EnumRegistry.php` and `app/Providers/RepositoryServiceProvider.php` | every enum, every repository binding |
| `Providers/AppServiceProvider.php` (`MORPH_MAP`) | every audited model's alias |
| `config/training.php` | every screen's guide entry |
| `resources/js/components/app-sidebar.tsx` | every link |
| `routes/*.php` | every route |

**3. Layers that split safely**, one agent each, once the registries above exist: migration + model;
repository interface and Eloquent class with `tests/Feature/Repositories/{Module}/`; commands, the
deletion guard and `tests/Unit/Commands/{Module}/`; queries and `Http/Resources`; the page and its
form dialog; the English and the Bangla guides. A brief names the **exact files that agent may write**
and the sibling it copies (`Department` for a company-scoped table, `Designation` for a group-wide one).

**4. Order.** Registries first (so the agents' code resolves) → the per-layer agents in parallel →
routes and sidebar → documentation and guides **last**. The `docs-sync` Stop hook reads the working
tree and `architecture-sync` fires on each edit, so documentation landing last clears both.

**5. Every agent is told to use Serena** for code retrieval and editing (CLAUDE.md), and not to run
the full suite. **Generated output is nobody's to write**: `resources/js/actions|routes|wayfinder` and
`lib/enums.ts` are regenerated (`wayfinder:generate`, `enums:sync`) by the orchestrator.

**6. Verification is the orchestrator's.** One `composer ci:check` after the merge, and
`php artisan training:gaps` — not one per agent. An agent's report is a claim, not proof: read the
diff before relying on it.
