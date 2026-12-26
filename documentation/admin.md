# Admin Module — Reference

> **Scope.** What the Admin surfaces do and *why* they are built this way. Where things live and what
> they are called is [`ARCHITECTURE.md`](../ARCHITECTURE.md)'s job — this file links there rather than
> restating it, so a decision never has two copies that can disagree.
>
> Update this file in the same change as any Admin surface it describes.
>
> **Dates and times** on every Admin screen (Audit Logs, Sent Mails, Users, the audit dialogs, the
> Application Settings "last updated" lines, the notification bell) render through `formatDateTime()`
> as `08/11/2026, 10:16:48` — day first, 24-hour, the same on the server and in the browser
> ([frontend.md §1](frontend.md)).

---

## 1. Overview

| Sub-area | Backend | Page | Permission(s) |
| --- | --- | --- | --- |
| a. Users | `Admin\UserController`, `Commands\Admin\*UserCommand`, `Queries\Admin\User*Query` | `pages/admin/users/index.tsx` | `admin.users.*` |
| b. Roles | `Admin\RoleController`, `Commands\Admin\*RoleCommand`, `Queries\Admin\RoleListQuery` | `pages/admin/roles/index.tsx` | `admin.roles.*` |
| c. Permission catalogue | `Admin\PermissionController`, `Admin\PermissionService` | `pages/admin/permissions/index.tsx` | `admin.permissions.view` |
| d. Audit log | `Admin\AuditLogController`, `Admin\AuditLogService` | `pages/admin/audit-logs/index.tsx` | `admin.audit-logs.view` ★ |
| e. Application Settings → Mail Server | `Admin\MailSettingController`, `Commands\Admin\{UpdateMailSetting,SendMailSettingTest}Command`, `Admin\MailSettingService` (the mailer) | `pages/admin/application-settings.tsx` | `admin.mail-settings.{view,update}` ★ |
| f. Application Settings → Quick Login | `Admin\QuickLoginSettingController`, `Commands\Admin\UpdateQuickLoginSettingCommand` | same page | `admin.quick-login.{view,update}` ★ |
| g. Sent Mails | `Admin\SentMailController` | `pages/admin/sent-mails/index.tsx` | `admin.sent-mails.view` ★ |
| h. Application Settings → Branding | `Admin\BrandingSettingController`, `Commands\Admin\{UpdateBranding,RemoveBrandingImage}Command`, `Admin\BrandingService` (the disk and the cache) | `pages/admin/application-settings.tsx` | `admin.branding.{view,update}` |
| i. Application Settings → Import Limits | `Admin\ImportLimitController`, `Commands\Admin\UpdateImportLimitsCommand` | same page | `admin.import-limits.{view,update}` ★ |
| k. Enum catalogue ([§3.4](#34-the-enum-catalogue)) | `Admin\EnumController`, `Admin\EnumService` | `pages/admin/enums/index.tsx` | `admin.enums.view` |
| j. Companies ([§10](#10-companies)) | `Admin\CompanyController`, `Commands/Admin/*CompanyCommand`, `Admin\SelectedCompany` | `pages/admin/companies/index.tsx` | `admin.companies.*`, `admin.users.assign-companies` |
| l. Countries ([§11](#11-countries)) | `Admin\CountryController`, `Commands/Admin/*CountryCommand`, `Admin\CountrySeeder` | `pages/admin/countries/index.tsx` | `admin.countries.*` |

★ `SUPER_ADMIN_ONLY` — no role receives it by rule; an administrator can still grant it by hand.

Routes: `routes/admin.php`, prefix `admin/`, names `admin.*`. Every route carries its own
`permission:` middleware; nothing is gated by role name.

## 2. Users

### 2.1 The account

| Field | Rules |
| --- | --- |
| `name` | required |
| `username` | required, 3–30, letters/digits/`.`/`-`/`_`, starts with a letter or digit, no `@`; **unique including deleted users**; stored lowercase |
| `email` | required, valid, **unique including deleted users**; stored lowercase |
| `phone` | optional, digits and `+ ( ) -` |
| `employee_code` | optional, unique including deleted users |
| `status` | `A` active / `I` inactive (`RecordStatus`) — inactive cannot sign in |
| `avatar_path` | optional photo, jpg/png/webp ≤ 2 MB, `public` disk `avatars/{uuid}.ext` |
| `theme` | the user's own choice (Settings → Appearance) |
| `last_login_at`, `last_login_ip` | stamped on every sign-in |
| `must_change_password` | set when someone else set the password ([§2.4](#24-passwords-and-the-credential-mails)); cleared when the user saves their own |
| `selected_company_id` | the company the user works in, remembered across sessions ([§10.3](#103-the-selected-company)) |
| `inserted_by`, `last_updated_by` | stamped by `ActorObserver` |

A user signs in with **either their username or their email** in one field.

### 2.2 Lifecycle

```
create ──► active ──(edit status)──► inactive ──► active
   │          │
   │          └──(delete)──► deleted (soft) ──(restore)──► active
   │                              └──(force delete)──► gone (audit history stays)
```

- **Deactivate** (edit → status Inactive): the account stays, cannot sign in, and a session already
  open is ended on its next request (`EnsureUserIsActive`).
- **Delete** is soft: the user moves to the **Deleted** tab and cannot sign in; their username, email
  and employee code stay reserved.
- **Restore** brings them back with their old password.
- **Force delete** removes the row and the photo for good. The audit trail keeps a
  `force-deleted` row naming who they were (and no second `deleted` row), and every row they ever
  wrote keeps their name (`actor_name` is stamped at write time).

### 2.3 Guards — what is refused and why

These live in `Commands\Admin\UserGuards`, injected by every user command, not in policies, because the super-admin
`Gate::before` bypass would let a super admin through any gate — and these rules must hold for them.

| Action | Refused when | Why |
| --- | --- | --- |
| Deactivate | it is yourself | you would lock yourself out |
| Deactivate | the user is the **last active super admin** | nobody could administer anything |
| Delete / force delete | yourself, or the last active super admin | same |
| Change roles | it is yourself | no self-escalation (or self-demotion by accident) |
| Revoke `super-admin` | the actor is not a super admin | only a super admin may take it away |
| Revoke `super-admin` | the user is the last active super admin | as above |
| Grant `super-admin` | the actor is not a super admin | `RoleAssignmentRules` refuses it at validation |
| **Any change to a super admin's account** — edit, set password, delete, restore, force delete, companies | the actor is neither a super admin nor that user | setting their password, or changing their email and resetting it, would be signing in as them (owner, 2026-12-26). The row's buttons are disabled for such an actor |

"Last *active* super admin" counts only active, non-deleted holders: an inactive super admin cannot
sign in, so it does not count as a way back in.

Refusals are toasts (`error`), not validation errors — see
[`ARCHITECTURE.md` §8.8](../ARCHITECTURE.md#88-toasts-carry-severity-and-they-clear-themselves).

### 2.4 Passwords and the credential mails

- New users and administrator-set passwords follow the one password policy
  (`config/auth.php → password_policy`); the dialogs show the live checklist.
- **"Email this user"** (ticked by default) queues `UserWelcomeMail` / `UserPasswordResetMail` on the
  `mail` queue. The queued payload is encrypted (`ShouldBeEncrypted`); the copy in Sent Mails has the
  password masked. The audit trail records that it was mailed and to whom.
- A password set by an administrator is audited as its own `password-reset` event (the `updated` row
  carries no values, because `password` is never written to the trail), and the user gets a bell
  notification ([§6](#6-notifications)).
- **A password an administrator sets is temporary** (owner, 2026-10-29): a new user, and a user whose
  password was reset by someone else, must choose their own at next sign-in — every page sends them
  to Settings → Security until they do (`users.must_change_password`, ARCHITECTURE §9.2). The same
  holds for an account opened from HRM → Employees.

### 2.5 The screen

One page, `admin/users`, with **Active** and **Deleted** tabs; filters per column (name/email,
username, code, phone, role, status); sort by name, username, code, last sign-in. Every action is a
dialog; buttons appear only for holders of their permission (`useCan`) and are disabled on your own
row and on the last active super admin. Username and email are checked for availability as they are
typed (`GET admin/users/availability`).

## 3. Roles and permissions

### 3.1 The catalogue is code

Permissions are defined in `database/seeders/Admin/RolePermissionSeeder::CATALOGUE` and described in
`App\Services\Admin\PermissionDescriptions`. The **Permissions** page is read-only: it shows what
each permission allows and which roles hold it. A permission is added by adding it to the catalogue,
its sentence, and the code that checks it — `PermissionDescriptionsTest` fails on a missing sentence.

| Permission | Allows |
| --- | --- |
| `admin.users.view` / `create` / `update` / `delete` / `restore` / `force-delete` | the users list and its actions |
| `admin.users.reset-password` | set another user's password |
| `admin.users.assign-roles` | change another user's roles |
| `admin.users.assign-companies` | change the companies another user may work in ([§10.2](#102-user--company-access)) |
| `admin.companies.view` / `create` / `update` / `delete` / `restore` / `force-delete` | the Company master ([§10.1](#101-the-company-master--admin--companies)) |
| `admin.roles.view` / `create` / `update` / `delete` | roles |
| `admin.permissions.view` | the catalogue (it now also lists `projects.management.projects.*`, including `change-stage` and `reopen`, `projects.management.members.{create,update,delete}` and `projects.management.tender-documents.{create,update,delete,upload}` and `projects.management.tender-products.{create,update,delete}` (each of the three also needs the actor to be the project manager or a team member — a super admin passes, [owner 2026-12-23](projects.md#tender-products--built)), each with its sentence; the `upload` note says that holding it is not enough — the user must also be the document's responsible member or the project manager (or, with nobody responsible, a team member) — and that **a super admin may upload to any document**, [owner 2026-12-23](projects.md#tender-documents--built)) |
| `admin.enums.view` | the enum catalogue ([§3.4](#34-the-enum-catalogue)) |
| `admin.audit-logs.view` ★ | the audit trail |
| `admin.mail-settings.view` / `update` ★ | Mail Server tab, test mail |
| `admin.quick-login.view` / `update` ★ | Quick Login tab |
| `admin.branding.view` / `update` | Branding tab: upload or remove the logo and favicon |
| `admin.import-limits.view` / `update` ★ | Import Limits tab: the caps every spreadsheet import is read under |
| `admin.sent-mails.view` ★ | Sent Mails |

### 3.2 Seeded roles

| Role | Gets | Notes |
| --- | --- | --- |
| `super-admin` | everything | passes every check via `Gate::before`; cannot be edited or deleted |
| `admin` | every `admin.*` and `settings.*` except ★ | day-to-day administration |
| `viewer` | every `*.view` and every `*.view-all` except ★ | read-only; `.view-all` is a separate suffix rule so it does not accidentally miss a sibling `.view` action |
| `project-manager` | every `projects.*` except `projects.settings.tender-types.{delete,restore,force-delete}` `projects.settings.units.{delete,restore,force-delete}`, `projects.settings.certification-categories.{delete,restore,force-delete}` and `projects.settings.certifications.{delete,restore,force-delete}` | the Projects module; tender types, units of measure, certifications and certification categories are shared by every company, so their removal stays with super-admin (`ROLE_EXCLUSIONS`, [`projects.md` §4](projects.md#tender-types--built)) |
| `accountant` | every `accounting.*` | the Accounting module (menu: Accounts) |
| `hr-officer` | every `hrm.*` except `hrm.designations.{delete,restore,force-delete}` | the HRM module; designations are shared by every company, so their removal stays with super-admin (`ROLE_EXCLUSIONS`, [`hrm.md` §4.2](hrm.md#42-designations--built)) |
| `project-member` | exactly `projects.management.projects.view`, `projects.management.tasks.report` and `projects.management.tender-documents.upload` | the narrowest seeded role (owner, 2026-12-26): an employee's own sign-in account, granted by an administrator — opening the account itself (`hrm.employees.create-account`) still gives no role. Can open the projects they manage or are an active team member of, file their own task reports, and upload or remove the files of a tender document they are responsible for (or of one with nobody assigned, on a project they are on); nothing else |

Each non-super role has a demo account outside production (`admin`, `viewer`, `pm`, `accountant`,
`hr`, `member`, password `password`), offered by Quick Login. `member` is not linked to an HRM
employee, so it can sign in and hold the permissions but every team-lock guard refuses it — the role
is meant for a real employee's account.

The rules are prefixes/suffixes, so a permission added later reaches the right roles on the next seed.

### 3.3 The roles screen

Create and edit in a dialog: a kebab-case name and the grouped permission picker (hover a permission
for what it allows). A role still held by users cannot be deleted (`warning` — unassign it first); the
super-admin role cannot be edited or deleted (`error`). Every grant change is audited by name
(`permissions-changed`), and a user whose roles change is notified.

### 3.4 The enum catalogue

**Admin → Enums** (`admin/enums`, `admin.enums.view`; owner, 2026-11-02) shows every enum the
application ships: each fixed list of choices, what it is for, its cases, the value stored for each
and — for an enum people pick from on screen — its label. Like the permission catalogue it is
**read-only, because enums are code**: a case is added or renamed in its PHP enum, never here.

- **Source.** `Admin\EnumService::catalogue()` reads `EnumRegistry::toArray()` (ARCHITECTURE §9.8),
  so an enum appears the moment it is registered. The module is the enum's namespace folder
  (`General` for the root of `app/Enums/`, `Project Management` for `ProjectManagement/`), and the
  one-line purpose is the first paragraph of the enum's class docblock, with `{@see …}` references
  reduced to plain names. **That docblock paragraph is therefore user-visible copy** — write it as a
  sentence a person can read.
- **Layout.** One card per enum, grouped by module, with a search box (enum name, id, purpose, case,
  stored value or label) and a module filter, both applied in the browser. It is **not paginated**:
  a short catalogue from code is the one exception to the list standard (ARCHITECTURE §8.6).
- **Who.** `admin.enums.view` reaches `admin` (the `admin.` prefix) and `viewer` (every `.view`) by
  rule; enum values are not secret.

## 4. The audit trail

- Every create/update/delete/restore of `User`, `Role`, `Permission`, `Company`, `MailSetting`,
  `QuickLoginSetting`, `BrandingSetting`, `ImportLimit`, the HRM `Department`, `Designation` and
  `Employee`, the Projects `Client`, `ProductCategory`, `Product`, `Supplier`, `SupplierCategory`, `TenderType`, `Unit`, `CertificationCategory` and `Certification`, and `SheetImport` (staged, confirmed, cancelled — not the rows it wrote) is recorded with
  old and new values; secrets (`password`, `remember_token`, the SMTP password) never are. The
  record-type filter is the morph map (`AppServiceProvider::MORPH_MAP`).
- Also recorded: role, permission and company grants (`companies-changed`), changes to a project's team (`members-changed`, written on the *project* — [`projects.md`](projects.md#project-members--built)), changes to a project's tender documents and their files (`tender-documents-changed`, also on the project), changes to a project's tender product list (`tender-products-changed`, also on the project — [`projects.md`](projects.md#tender-products--built)), and each **view** and **download** of a tender document's file (`tender-document-viewed`, `tender-document-downloaded` — the one read the audit trail records, owner 2026-12-23; [`projects.md`](projects.md#tender-documents--built)), a project's tasks (`tasks-changed` — created, reassigned, extended, submitted, reviewed, deleted, restored, permanently deleted, or a thread file added or removed, also on the project, owner 2026-12-26) and a deleted thread comment (`task-comment-deleted` — the one entry a task's otherwise-unaudited comment thread allows erasing, so the erasure itself is recorded), administrator password resets, force deletes, mails
  queued, the mail-server password changing, test mails, sign-ins, sign-outs and failed sign-ins (the
  login typed, never the password).
- Console writes (seeders, tinker, migrations) are **not** audited — another reason not to change data
  that way.
- The viewer lists newest first, filters by person, event, record type and IP; the eye opens the diff
  and the clock opens the record's whole history. User ids inside values are shown as names.
- The same history dialog also opens from a record's own page: the
  [Project Details page](projects.md#project-details-page) has a **History** button, shown only to
  holders of `admin.audit-logs.view`. The dialog is therefore a shared component
  (`components/shared/audit-history-dialog.tsx`).

Mechanism: [`ARCHITECTURE.md` §9.3](../ARCHITECTURE.md#93-audit-logging).

## 5. Application Settings

One page, a tab per setting, each with its own `.view` / `.update` pair; the page opens for either
`.view` and a tab you cannot read is simply not there.

### 5.1 Mail Server

- **SMTP** (host, port, SSL/STARTTLS/none, username, password) or **Log only** (written to
  `storage/logs/mail.log`, nothing sent), plus the sender address and name.
- The password is encrypted with `APP_KEY` and never sent to the browser; leave it blank to keep the
  stored one. If the database was copied from a machine with a different `APP_KEY`, the page says the
  password cannot be read — enter it again.
- **Send test mail** goes to your own address, synchronously, so a failure shows at once.
- The row was seeded once from `MAIL_*` in `.env`; after that `.env` mail settings are ignored.

### 5.2 Quick Login

A development aid: one-click sign-in buttons on `/login` for the seeded `superadmin` and the demo
accounts of `DemoUserSeeder::ACCOUNTS` — `admin`, `viewer`, `pm`, `accountant`, `hr`, `member`
(password `password`). **Shown only when switched on *and* `APP_ENV` is `local` or
`testing`** — production never renders them, whatever the switch says. An account that is missing or
inactive gets no button.

### 5.3 Branding

The application's **logo** and the **favicon** in the browser tab (owner, 2026-10-28). The name stays
`APP_NAME` in `.env`.

- **Logo**: PNG, JPG or WebP, ≤ 1 MB. It replaces the placeholder mark in the sidebar (the name stays
  beside it) and is shown large on the sign-in screens. One image serves every theme, so a
  transparent background works best. Mails stay text-only.
- **Favicon**: a square PNG, or an ICO, ≤ 256 KB. Without one, the tab uses the logo; without
  either, the built-in `public/favicon.*` icons.
- **No SVG.** An uploaded SVG opened directly would run its scripts on this domain, so uploads are
  raster only.
- Files go to the `public` disk at `branding/{uuid}.{ext}` (needs `php artisan storage:link`); a
  replaced or removed image's file is deleted. A new upload gets a new URL, so no browser keeps the
  old one. **Remove** brings the default back.
- The effective URLs are shared to every page as `branding` and read by `app.blade.php` for the
  `<link rel="icon">`; they are cached (`BrandingService::urls()`) and every save forgets the cache.
- `admin.branding.{view,update}` are **not** super-admin-only: the `admin` role holds both by rule.

### 5.4 Import Limits

The caps the spreadsheet-import engine reads every upload under
([`ARCHITECTURE.md` §9.13](../ARCHITECTURE.md#913-spreadsheet-imports)): **maximum rows per workbook**
(counted across every tab, blank rows excluded), **maximum columns per sheet** and **maximum
worksheets per workbook**. Each is at least 1 — there is no "unlimited" — and at most 100,000 / 1,000 /
100.

- One row in `import_limits` (`App\Models\ImportLimit`, at the root of `Models/` because the engine
  owns it). **Not seeded**: until the first save the defaults in `config/sheet-import.php` apply, and
  the first save creates the row.
- The **file-size cap** is shown but not editable: PHP's own `upload_max_filesize` bounds it, so it
  stays in `config/sheet-import.php` (`max_file_size_kb`) to be changed together with the PHP
  configuration.
- `admin.import-limits.{view,update}` are `SUPER_ADMIN_ONLY`: a higher cap lets one upload take more of
  the server's memory.

## 6. Sent Mails

Every mail the mailer handed over, newest first, filterable by recipient, subject and kind; the eye
previews the stored copy in a sandboxed frame. Passwords in stored copies are masked. A mail that
failed in the queue is not here — look in `failed_jobs`.

## 7. Notifications

`AccountChanged` reaches a user (bell + live push) when an administrator changes their roles or sets
their password. It is best effort: if it cannot be sent, the change still stands.

## 8. Extending Admin

Follow [`ARCHITECTURE.md` §10](../ARCHITECTURE.md#10-adding-a-feature-to-an-existing-module) or invoke
the `admin-crud` skill — or `master-crud` for a master table Admin owns, such as Companies. A new Application Settings tab: a singleton model (`SINGLETON_ID = 1`,
`current()`), its `.view`/`.update` pair, a section method in `ApplicationSettingController::edit()`,
a panel in `components/admin/application-settings/`, and a tab entry in the page.

## 9. Testing

Each Admin screen has a training guide under `resources/js/components/training/guides/admin/`,
changed in the same change as its screen ([`training.md` §8](training.md#8-status)).

`tests/Feature/Admin/`: `UserTest`, `RoleTest`, `CompanyTest`, `UserCompanyAssignmentTest`, `PermissionCatalogueTest`, `RbacTest`,
`PermissionDescriptionsTest`, `AuditTrailTest`, `AuditLogViewerTest`, `ApplicationSettingTest`,
`BrandingSettingTest`, `ImportLimitTest`, `SentMailTest`; the header switcher is
`tests/Feature/Settings/CompanySelectionTest`. The import engine itself is proved in
`tests/Feature/Imports/` against fixture importers in `tests/Fixtures/Imports/`. Helpers in `tests/Pest.php`: `userWithPermissions(...)`, `superAdmin()`,
`assertToast($response, $type)`, `compliantPassword()`, `fakeBreachedPasswordLookup()`,
`workbookFixture([...])` / `uploadedWorkbook([...])` (an `.xlsx` built from `[tab => rows]`). Audit
assertions turn auditing on with `config(['audit.console' => true])` after the fixtures.

## 10. Companies

> **Built 2026-10-29** (owner's decisions of that day). The rule it sets is
> [`ARCHITECTURE.md` §9.10](../ARCHITECTURE.md#910-multi-company).

Nexora serves **one or several companies of an organization in one installation**. Every HRM, Accounting and
Projects record (a Projects client, product, product category and verification item included) belongs to a company, and each company keeps its own ledger and payroll. Admin owns
the company list because it is master data every module needs and no one business module owns.

### 10.1 The Company master — Admin → Companies

| Column | Rule |
| --- | --- |
| `name` | Required, up to 150. Trimmed, inner spaces collapsed. Unique across **every** company, ignoring case, soft-deleted ones included. |
| `short_code` | Required, up to 10, letters and digits joined by single `-`/`_`. Stored in capitals; unique like the name. Shown in the header switcher. |
| `status` | `A` / `I`. An inactive company cannot be selected; anyone working in it is moved on. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. |

- **Active / Deleted tabs**, as Users: delete moves a company to Deleted, where it can be restored or
  permanently deleted. A deleted company **keeps its name and short code reserved**; creating a
  duplicate says to restore it instead.
- **Bulk delete** on both tabs (ARCHITECTURE §8.6): tick rows — the header box ticks the page — and
  delete them (Active) or delete them for good (Deleted), behind `admin.companies.delete` /
  `admin.companies.force-delete`. A company something belongs to cannot be ticked; the server re-checks
  each and names any it kept in a `warning` toast.
- **A new company starts with the Projects product-category starter set** (owner, 2026-11-03):
  `CreateCompanyCommand` adds the 13 categories of `AddProductCategoryStarterSetCommand::STARTER` in the same
  transaction, each an audited create ([`projects.md` §4](projects.md#product-categories--built)).
- **Deletion guard:** `Commands/Admin/CompanyDeletionGuard` refuses delete and permanent delete while
  any Projects project, department, employee, Projects client, Projects supplier, Projects product,
  Projects product category or Projects verification item belongs to the company, deleted ones
  included (the counts drop the company scope) — projects are checked first (a project holds a client
  and an employee, 2026-12-22), then departments, then employees, then clients, then
  suppliers, then products (a product holds its category, so products must go first), then product
  categories, then verification items, and the sentence names which. The button is disabled with the reason on hover; the server answers a `warning` toast.
  Deactivating is the normal way to retire a company. **Because every company made on this screen has
  its starter product categories, deleting one means permanently deleting those categories first**
  (owner, 2026-11-03, choosing that over removing them with the company).
- No spreadsheet import — a handful of rows, entered by hand.
- Permissions: `admin.companies.{view,create,update,delete,restore,force-delete}` — the `admin` role
  receives them by rule, `viewer` the `.view`.

### 10.2 User ↔ company access

The `company_user` pivot. On Admin → Users, the building button opens **Companies for {user}**: one
tick box per undeleted company, inactive ones marked (a grant outlives a deactivation). Its own
permission, `admin.users.assign-companies`; **nobody changes their own companies** (`UserGuards::companyAssignmentBlocker()`). The change is audited as `companies-changed` with the ids before and
after, the user is told in the bell, and a selection the new set no longer covers is cleared.

**A super admin needs no grant**: they may work in any active company.

### 10.3 The selected company

A user works in **one company at a time**, chosen from the switcher in the header
(`components/company-switcher.tsx` → `PUT settings/company`, `company-selection.update`, no
permission gate) and remembered in `users.selected_company_id` between sessions and devices.

`Services/Admin/SelectedCompany` answers "which company?" for every request:

- **Usable** companies are the active, undeleted ones the user was granted — or every active one for
  a super admin.
- The remembered choice is honoured only while it is usable. When it stops being (deactivated,
  deleted, grant removed) it is cleared; when exactly one usable company is left it is chosen
  automatically, so someone with one company never picks it.
- Shared with every page as `auth.companies` and `auth.company`.

A company-scoped model uses `Concerns\BelongsToCompany`: its queries see only the selected company
(another company's row binds as a 404) and the company is stamped on create. A user with no company
still reaches Admin and Settings; an ERP page shows a "no company" panel instead of its table.

## 11. Countries

*(owner, 2026-11-02)* Admin → Countries is a **group-wide** master table — one list every company
shares, no `company_id` — shaped as HRM → Designations: restorable, Active / Deleted tabs, bulk delete
on both tabs, every action a dialog. It **ships filled** (ARCHITECTURE §9.14) — with Projects → Settings → Units of
Measure ([`projects.md` §4](projects.md#units-of-measure--built)) and Projects → Settings → Certifications with
their categories ([`projects.md` §4](projects.md#certifications--built)), one of the seeded master
tables (Projects → Settings → Product Categories is seeded too, but per company —
[`projects.md` §4](projects.md#product-categories--built)).

| Column | Rule |
| --- | --- |
| `name` | Required, up to 100. Trimmed, inner spaces collapsed. Unique across every country, ignoring case, soft-deleted ones included. |
| `iso2` | Required, exactly two letters (ISO 3166-1 alpha-2). Stored in capitals; unique like the name. |
| `iso3` | Required, exactly three letters (alpha-3). Stored in capitals; unique like the name. |
| `numeric_code` | Optional, exactly three digits (`050`), kept as text for the leading zero. Not unique. |
| `dial_code` | Optional, `+` and up to four digits, with an optional `-` area part (`+880`, `+1-684`). Not unique. |
| `currency_code` | Optional, three letters (ISO 4217), stored in capitals. Not unique (`EUR`). |
| `nationality` | Optional, up to 100 (`Bangladeshi`). |
| `status` | `A` / `I`. An inactive country stays on record but is not offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. |

- **Seeded.** `Database\Seeders\Admin\CountrySeeder` (called from `DatabaseSeeder`) holds the 249
  ISO 3166-1 entries. It only **adds**: a country whose ISO codes or name are already taken — by any
  row, a deleted one included, ignoring case — is skipped, so re-running `db:seed` never overwrites an
  admin's edit or collides with a renamed country. A country deleted **permanently** is added back on
  the next seed, so deactivating is the way to retire one. Seeded rows are console writes and carry
  no audit entry.
- A deleted country **keeps its name and ISO codes reserved**; creating a duplicate says to restore it
  instead.
- **List:** filters on ISO 2, ISO 3, dial code and currency (starts with), name and nationality
  (contains) and status; sorts on everything but nationality.
- **Deletion guard** (since Suppliers, 2026-12-26 — the first table with a `country_id`): a country a
  supplier names, deleted suppliers included, cannot be deleted or permanently deleted — *"One
  supplier belongs to this country. Deactivate the country instead, or move that supplier to another
  country first."* `suppliers.country_id` is `restrictOnDelete()`, and `CountryDeletionGuard`
  (`app/Commands/Admin/CountryDeletionGuard.php`) is injected by the delete and permanent-delete
  commands only — the bulk commands delegate to them and need no guard of their own
  (ARCHITECTURE §9.14). See [`projects.md` — Held certifications](projects.md#held-certifications).
- **Currencies:** the distinct, non-empty currency codes of the **active** countries are what a
  project's *Currency* is picked from (Projects → Management, [`projects.md` §4](projects.md#projects--built);
  `CountryRepository::activeCurrencyCodes()`). Deactivating or deleting the only country that uses a code
  takes it off that list for new choices; projects already holding it keep it.
- No spreadsheet import — the seeder is the bulk-load path.
- Permissions: `admin.countries.{view,create,update,delete,restore,force-delete}` — the `admin` role
  receives them by rule, `viewer` the `.view`; no ERP role.
