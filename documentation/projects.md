# Projects Module — Reference

> **📋 Planned — built so far: Projects → Management → the six project stage lists
> ([§4](#projects--built)), the project stage enum ([§4](#project-stages)), Clients
> ([§4](#clients--built)), Product Categories ([§4](#product-categories--built)), Products ([§4](#products--built)), Supplier Categories ([§4](#supplier-categories--built)), Suppliers
> ([§4](#suppliers--built)) with their country and held certifications ([§4](#held-certifications)),
> Tender Types ([§4](#tender-types--built)), Units of Measure
> ([§4](#units-of-measure--built)), Certification Categories
> ([§4](#certification-categories--built)), Certifications ([§4](#certifications--built)) and
> Verification Items ([§4](#verification-items--built)).** This is the agreed scope for the Project Management module (owner,
> 2026-10-28). It describes *what* the module will do and *why*; where things will live and what they
> are called is [`ARCHITECTURE.md`](../ARCHITECTURE.md)'s job. When the first slice is built, this
> file becomes its reference and the planned parts shrink as they ship.
>
> **🧪 POC overview:** `/projects` (`projects.dashboard`, permission `projects.dashboard.view`) shows sample data
> under a Preview banner. Its page body and `components/projects/sample-data.ts` are throwaway; the route,
> permission and role stay ([`ARCHITECTURE.md` §5](../ARCHITECTURE.md#5-module-registry)).

---


> **How a write happens here.** Every screen in this module follows the command/query/repository
> shape of `ARCHITECTURE.md` §7: a controller hands the work to a `Queries/ProjectManagement/*Query`
> or a `Commands/ProjectManagement/*Command`, the command owns the rules and returns a
> `CommandResult`, and only `Repositories/ProjectManagement/*` touches a table. Where this document
> names a deletion guard, it is a `{Resource}DeletionGuard` class beside those commands.

## 1. Overview

Project Management runs **client projects from contract to invoice**: what was agreed with the
customer, who works on it, the tasks and milestones, the hours logged, and what is ready to bill.
It keeps the **client list** the whole ERP bills and the **supplier list** the whole ERP buys from
(owner, 2026-11-02). It does not issue invoices itself. It raises **billing requests**, and Accounting turns them into
invoices ([§7](#7-links-to-other-modules)).

| | |
| --- | --- |
| Menu label | Projects |
| Namespace | `ProjectManagement` (`Http/Controllers/ProjectManagement/`, `Models/ProjectManagement/`, …) |
| Route file | `routes/projects.php` |
| Name / permission prefix | `projects.` |
| URL prefix | `projects/` |
| Pages | `pages/projects/*` |
| Setup lists | **Projects → Settings** in the menu, `projects/settings/` in the URL, `projects.settings.` in route and permission names; pages in `pages/projects/settings/*` |

**Every list built so far is a setup list under Settings** (owner, 2026-11-04). Settings is a row that
opens its links in the sidebar and has no page of its own, so `/projects/settings` is a 404, and the
old addresses (`/projects/clients` and so on) are gone, with no redirects. Overview stays directly
under Projects. A new setup list goes under Settings; the working screens to come go under
**Management** (below). The permissions were renamed by a migration, so what a role already holds is
kept ([ARCHITECTURE §6.2](../ARCHITECTURE.md#62-routes-and-permissions)).

### Management (agreed 2026-12-22; Projects built 2026-12-22)

*(owner, 2026-12-22)* **Projects → Management** is the second section of the module, beside Settings: where
Settings holds the reference data a project manager sets up once, Management holds the records they create
and run. Like Settings it is a sidebar row that opens its links and has no page of its own; its URL is
`projects/management/`, its permission names `projects.management.{resource}.{action}`, its
pages `pages/projects/management/*`. It reverses the 2026-11-04 rule that a working screen stays beside
Settings. The agreed links — each arrives as its own slice and adds its own section here:

| Link | What it is |
| --- | --- |
| **Projects** — **built**: Upcoming, Evaluation, Running, On Hold, Completed, Cancelled | A client project from lead to completion, carrying the `ProjectStage` lifecycle: **six lists over one table** ([§4](#projects--built)) |
| Milestones | The dated deliverables of a project |
| Tasks — **built** (a tab on the details page, [§4](#project-tasks--built)) | Work a project manager assigns to a team member, with a deadline, on every phase but Completed or Cancelled; unfinished tasks block the project from advancing |
| Members — **first slice built** (the team on the details page, [§4](#project-members--built)) | The employees on a project under its manager, each with a role; the per-contract billing rate comes with timesheets |
| Tender documents — **built** (a card on the details page, [§4](#tender-documents--built)) | The papers an Upcoming project's tender needs, with deadlines, who is responsible and the uploaded files |
| Tender products — **built** (a card on the details page, [§4](#tender-products--built)) | The goods an Upcoming project's tender asks for: product, quantity, unit, estimated price and delivery notes |
| Timesheets | Hours worked against a project, submitted and approved (ARCHITECTURE §9.11) |
| Billing Requests | What Projects raises for Accounting to invoice (ARCHITECTURE §9.12) |

The menu row is hidden while none of its links is visible, exactly as Settings is.

**Every record belongs to a company** ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)).
A user works in one selected company at a time and sees only that company's projects.

## 2. Scope

**In scope**

- Projects for a client, with contract terms: **milestone billing** (a fixed amount per milestone)
  or **time-and-materials** (hours × billing rate).
- Milestones, tasks (list and board views), and the project team.
- Timesheets: hours per employee per task per day, approved before they can be billed.
- Billing requests: an approved milestone or a batch of approved hours, sent to Accounting.
- Budget against actual: revenue billed, against cost (hours × the employee's cost rate).

**Out of scope**

- Issuing invoices, receiving payments and the customer ledger belong to **Accounting**.
- Payroll, attendance and leave belong to **HRM**. A timesheet is not attendance.
- Purchasing and material costs on a project. These can be added once Accounting has payables;
  the supplier list they will use is already here ([§4](#suppliers--built)).
- Gantt charts, resource levelling and dependencies between tasks. Reconsider after phase 1.

## 3. Phases

Build order across the ERP is **Company (Admin) → Projects → Accounting → HRM** (owner,
2026-10-28). Projects comes first, so it ships with two small early slices that belong to other
modules:

| Phase | Delivers |
| --- | --- |
| **0 — prerequisites** | Admin → Companies and user↔company access ([`admin.md`](admin.md#10-companies)) — **built**. **HRM-lite**: Employees, Departments, Designations ([`hrm.md`](hrm.md#3-phases)) — **built** 2026-10-29; employees carry the monthly salary the cost rate will come from. **Projects → Settings → Clients** ([§4](#clients--built)) — **built** 2026-11-02, in place of the planned Accounting → Customers. **Projects → Settings → Suppliers** and their **Supplier Categories** ([§4](#suppliers--built)) — **built** 2026-11-02, in place of Accounting phase 2's planned supplier list. |
| **1 — delivery** | Projects with contract terms, milestones, tasks (list + board), project members with billing rates, timesheets with approval. |
| **2 — billing** | Billing requests from approved milestones and hours. They wait as **ready to invoice** until Accounting's invoices exist, then become invoices. |
| **3 — profitability** | Budget against actual per project and per milestone, using the employee cost rate. |

## 4. Main entities

- **Project**: belongs to a company and a **client** ([below](#clients--built)). It has a project
  manager (an employee), a billing method (milestone or time-and-materials), a currency, start and
  end dates, a budget, a **stage** ([below](#project-stages)) and the usual Active/Inactive status.
- **Milestone**: a dated deliverable of one project. Under milestone billing it carries the amount
  to bill on completion.
- **Task**: belongs to a project and optionally a milestone. It has an assignee (a project member),
  a status column on the board, a priority, a due date and an estimate in hours.
- **Project member**: an **Employee** on a project, with a role on it and — later — a **billing rate**.
  The billing rate is per project because each contract sets its own. Built so far: the employee and
  the role ([below](#project-members--built)); the rate arrives with timesheets and billing.
- **Timesheet entry**: an employee, a project, an optional task, a date, hours, a note and an
  approval status.
- **Billing request**: a project, a source (a milestone, or a set of timesheet entries), an amount
  in the project currency, and a status (ready to invoice, invoiced, cancelled). Once invoiced it
  links to the Accounting invoice.

### Projects — built

*Built 2026-12-22 (owner). Projects → Management → Upcoming, Evaluation, Running, On Hold, Completed
and Cancelled — **six lists over one table**, one per [`ProjectStage`](#project-stages). Guide: Projects
→ Management (one shared guide, `projects/projects`, registered once per list).*

A **project** is company-scoped and restorable, laid out as a client ([§4](#clients--built)) with
the `ProjectStage` on top. Model `Project`, table `projects`; the page `pages/projects/management/projects/index.tsx`
serves all six lists, fed the stage by the route.

- **Fields:** a generated **project number**, a **name**, a **client** (this company's, active), a
  **project manager** (an active employee of this company), an optional **tender type**, a **billing
  method** ([`ProjectBillingMethod`](#billing-method) — milestone or time and materials), a **currency**,
  optional **start and end dates**, an optional **budget**, a **description**, the Active/Inactive
  **status** and the [tender fields](#tender-fields). Required: name, client, manager, billing method and currency. The end date cannot be before
  the start date; the budget takes at most two decimals.
- **The number** is `{COMPANY short code}-PRJ-{YYYY}-{0001}`, for example `ATL-PRJ-2027-0001`: made when
  the project is saved, never edited, unique across the whole table, counting up per company and per
  year, deleted projects included so a number is never reused.
- **The currency** is one of the distinct currency codes of the **active countries** (Admin →
  Countries); there is no currency master. It starts as BDT, and a project keeps its currency even if
  no active country uses it any more.
- **Created only on Upcoming** (`ProjectStage::initial()`). Every other list has no *New project*
  button and no create route; a project gets there through *Change stage*.
- **Change stage** is a row action and a bulk action, each project written one at a time so every move
  has its own audit row (the **stage history is the audit trail**, not a table). Any stage may move to any
  other, forward or back; moving to the stage it is already in is refused. **Leaving Completed or
  Cancelled is a reopen**: it needs `reopen` as well as `change-stage`, and the move is refused with a
  warning when the actor lacks it. The permission is passed to `ChangeProjectStageCommand` as a flag —
  commands never read the request.
- **Unfinished tasks block a forward move** (owner, 2026-12-26, `ProjectTaskGateGuard`): a move to a
  stage ranked **strictly higher** (`ProjectStage::rank()`: Upcoming 1, Evaluation 2, Running/On Hold 3,
  Completed 4, Cancelled unranked) is refused while any task of a lower-ranked stage is not yet
  `completed`, naming how many and where (*"2 open tasks in Evaluation. Complete them first."*). Moving
  backwards, to On Hold, or to Cancelled is never gated — On Hold shares Running's rank so pausing cannot
  be used to slip past it. A stage nobody wrote tasks for moves freely. Binds everyone, a super admin
  included — the only way past is to complete, reassign or delete the blocking tasks.
- **A Completed or Cancelled project cannot be edited** — `UpdateProjectCommand` refuses with a
  warning until it is reopened. The edit button is not drawn on those lists either.
- **Deleting** is restorable, as Clients: *Delete* moves a project to the Deleted tab of its list, where
  it can be restored (in the stage it was deleted from) or permanently deleted, singly or ticked
  together. Nothing references a project yet, so it has no deletion guard.
- **Routes:** the list of each stage is `projects.management.{stage}` at `projects/management/{stage}`
  (`on-hold` is the URL segment of On Hold); its writes are `projects.management.{stage}.update`,
  `.destroy`, `.stage`, `.bulk-stage`, `.restore`, `.force-delete`, `.bulk-destroy` and
  `.bulk-force-delete`, plus `.store` on `upcoming` only, and `.show`, the [details page](#project-details-page).
  **A write reached from another stage's route is a 404** — `{project}` is bound inside the route's stage
  (`AppServiceProvider::configureRouteBindings()`), so a project someone else moved meanwhile cannot be
  edited by a stale page ([ARCHITECTURE §6.2](../ARCHITECTURE.md#62-routes-and-permissions)).
- **Each list** filters by number (starts with), name (contains), client, manager, billing method and
  status, and sorts by number, name, start date, end date, budget and created date (Upcoming and Evaluation
  also by tender submission); the number and name open the [details page](#project-details-page). It has the
  Active/Deleted tabs and bulk actions as Clients. The stage is the list, not a filter.
- **What a project holds** (guards, [ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  `client_id`, `tender_type_id` and `manager_employee_id` restrict on delete, and `ClientDeletionGuard`,
  `TenderTypeDeletionGuard` and `Hrm\EmployeeDeletionGuard` refuse the delete, permanent delete and both
  bulk verbs while a project — a deleted one included — names the row. A company that still has projects
  cannot be deleted either (`CompanyDeletionGuard`).
- **A team under the manager** ([Project members](#project-members--built)): the manager leads it, so
  someone **actively** on the team cannot be made the manager (*"This person is a member of the project.
  Remove them from the team first."*, on the field), and an employee **actively** on any team — a deleted
  project's included — cannot be deleted (`Hrm\EmployeeDeletionGuard`, counted through
  `ProjectMemberRepository`, active rows only since 2026-12-26: a member is deactivated, never deleted,
  so the guard clears once every team they were on has let them go). A task still naming the employee as
  its assignee protects them independently, through `project_tasks.assignee_employee_id`'s own
  `restrictOnDelete()`.
- **No spreadsheet import.** Milestones, timesheets and billing requests are the next Management
  slices and are not built; members and tasks have their first slice.

Tests: `tests/Feature/ProjectManagement/ProjectTest.php` (access, each stage's list, scoping, the
generated number, validation, the tender fields, the details page, stage changes and the reopen rule,
delete/restore/bulk, and the three deletion guards), `tests/Unit/Commands/ProjectManagement/ProjectCommandsTest.php` (the rules against
doubles) and `tests/Feature/Repositories/ProjectManagement/ProjectRepositoryTest.php`.

#### Tender fields

*(owner, 2026-12-23)* Three columns on `projects` beside the tender type, all nullable:

| Field | Column | Rule |
| --- | --- | --- |
| Tender security amount | `tender_security_amount` `decimal(15,2)` | The security deposited with the bid, **in the project's currency**. At least 0, two decimals. **0 records that none was asked for.** |
| Tender submission date | `tender_submission_at` `dateTime` | A date **and time**, past dates allowed, **not** checked against the start date. A wall-clock value: stored and shown exactly as typed, never converted between time zones. |
| Tender description | `tender_description` `text` | Up to 5,000 characters. |

- **All three are required when a tender type is chosen** and optional without one (`required_with`).
  Without a tender type any values entered are kept.
- A project saved before these fields existed is left as it is — it still changes stage — and the **next
  edit** asks for all three.
- The form places them directly under *Tender type* and marks them required as soon as a type is chosen.
- **Upcoming** and **Evaluation** carry a sortable *Tender submission* column; the other lists do not. The
  amount and the description are read on the form and the details page only.

#### Project details page

*Built 2026-12-23 (owner).* `projects/management/{stage}/{project}`
(`projects.management.{stage}.show`), page `pages/projects/management/projects/show.tsx` — the place every
operation on one project is done, and where the later slices (milestones, tasks, members, …) will be
added. It is the application's first details page ([ARCHITECTURE §8.9](../ARCHITECTURE.md#89-a-details-page-shows-one-record-and-everything-done-to-it)).
Guide: Projects → Management → Project details (`projects/project-details`, registered once per stage).

- **Opened** from the number or name in a list; the row icons stay on the lists. Permission
  `projects.management.projects.view`, nothing new.
- **Layout:** a link back to the stage's list; number, stage and status; the name; the actions; the
  deleted / closed notices; then **four tabs** (owner, 2026-12-24) on every stage: **Overview** (the default),
  **Team (n)**, **Tender documents (n)** and **Tender products (n)**. The counts are in the labels, the
  Team count includes the manager, and the documents tab carries a red badge with the number of **overdue**
  papers while the project is Upcoming and not deleted (a closed project does not carry a standing warning).
  The open tab is in the address — `?tab=team`, `documents` or `products`; Overview has none, and an unknown
  value is Overview — so a refresh, a saved dialog and a shared link stay on it. Switching is client-side: it
  does not re-run the page's queries. A change of stage forwards the old address to the new stage's one and
  **keeps `?tab=`**.
- **Overview tab:** a **summary**, then the facts. The tiles are *Budget*, *Estimated tender products* (the
  total of the priced lines) and — only when the project has a tender type — *Tender security* and *Time left
  to submit*; the countdown (*5 days left*, *1 day left*, *Due today*, *Date passed*) runs **only while the
  project is Upcoming** and is worked out in the browser, by calendar day; on any other stage the tile shows the
  submission date. Three blocks follow, each with a **View …** link to its tab: **Tender documents** (*3 of 7
  uploaded*, how many are overdue while Upcoming, the next deadline among papers with no file), **Team** (how
  many people, including the manager, and their names) and **Tender products** (how many lines, and how many
  have no price). Then the cards *Key facts* (project manager, billing method, currency, start and end dates),
  *Tender* (type, submission date, description), *Client*, *Description* and *Record*. **Each fact is shown
  once**: the budget and the security amount are tiles and are not repeated in a card.
- **Team tab** is the [*Team* card](#project-members--built) — the manager is its first row, so there is no
  separate *Project manager* card any more. The **Tender documents** and **Tender products** tabs are the
  [documents](#tender-documents--built) and [products](#tender-products--built) cards, unchanged.
- **Contacts:** the client's code, contact person, phone and email; the manager's employee ID,
  designation, **official** mobile and email. The salary and the personal mobile are never sent.
- **Actions** are the row's, through the same dialogs and routes, each behind its own permission: *Change
  stage*, *Edit* (not on a Completed or Cancelled project), *Delete*, and — on the Team tab — *Add
  members* and each member's *Change role* and *Remove*, and — on the Tender documents tab — *Add document*, each
  document's *Files*, *Edit* and *Remove* and the file viewer, and — on the Tender products tab — *Add product* and each
  line's *Edit* and *Remove*. A **deleted** project opens read-only
  with *Restore* and *Delete permanently*. **History** opens the audit history dialog for people with
  `admin.audit-logs.view`.
- **Record** shows who created and last changed the project, in the reader's own time. A row no
  signed-in user wrote (demo data) shows a dash.
- **After a stage change** the page follows the project: the old address, like any old link, **redirects
  to the current stage's address**, keeping the toast. Writes are still refused from a stale stage.
- **A project that cannot be shown** — another company's (switching company while viewing one),
  permanently deleted, or an unknown number — redirects to that stage's list with *"That project was not
  found in the company you are working in."*, unless a toast is already on its way.
- **A new project** still returns to the Upcoming list, as before.

#### Project members — built

*Built 2026-12-23 (owner).* The **team** of a project, kept on its [details page](#project-details-page): the
employees working under the project's manager, each with a role on **this** project. Model
`ProjectMember`, table `project_members`; reached only from the details page, so it has no list, no
sidebar link and no guide of its own — [`projects/project-details`](#project-details-page) covers it.

- **Team leader is the project manager.** The Team tab shows the manager first (badge *Project manager*),
  then the members in the order they joined. Nobody is both: the manager cannot be added as a member, and
  someone on the team cannot be made the manager until removed from it (the project form says so on the
  *Project manager* field; the command refuses it too).
- **A member is** an active employee of the project's company, **once per project**
  (`unique(project_id, employee_id)`), with a **role on the project** — required text, up to 100
  characters, trimmed and spaces collapsed. The dialog starts each row's role as the employee's
  **designation** and the person may change it; the designation itself is HRM's and is shown beside it.
  The official phone and email are shown, never the salary or the personal number.
- **Add members** (`projects.management.members.create`) is one dialog for several people: choose an
  employee and a row appears; choose more; edit roles; save. **All or nothing** — if one row is refused (an
  inactive or other company's employee, the manager, someone already on the team, the same person twice)
  nothing is written and the row is marked. At most 50 rows a save. The picker offers only people who
  could be added.
- **Change role** (`projects.management.members.update`) changes the role and nothing else; to swap a person,
  remove them and add another. Saving the same role writes and records nothing.
- **A member is deactivated, never deleted** (owner, 2026-12-26, superseding the 2026-12-23 "removed"
  shape). `project_members.status` (`RecordStatus`, [ARCHITECTURE §9.3.1](../ARCHITECTURE.md#931-activeinactive-status))
  marks whether a row is currently on the team; the row itself is permanent, so a completed task or a
  past tender-document responsibility always keeps its author. The Team tab shows the manager, then the
  **active** members in the order they joined, then — in a separate, read-only **Inactive** section — anyone
  deactivated, each with an **Activate** action.
  - **Deactivate** (`projects.management.members.deactivate`) is refused outright while the member carries
    an **open task** or is **responsible for a tender document**: a successor — another **active** member of
    the same team — must be named, and both the open tasks and the responsibility transfer to them in the
    same write, and the successor is told through the bell of each open task handed over — and, while the project is Upcoming, of each tender document, as the manager is too (*"Choose who takes over 3 open tasks and 1 tender document."*; *"Add another active member
    to the team before deactivating this one."* when nobody else is active). With nothing to transfer, no
    successor is asked for.
  - **Activate** (`projects.management.members.activate`) brings a deactivated member back; nothing from
    before the deactivation is pulled back — the member simply resumes acting.
  - **Adding the same employee again is refused**, pointing at Activate instead of letting a second row
    exist: the unique index on `(project_id, employee_id)` counts an inactive row too.
  - **An inactive member cannot act on the project**: not assignable to a task, not pickable as a tender
    document's responsible member, and no write access. A super admin is unaffected, as always.
  - `ProjectMemberRepository::activeEmployeeIdsIn()` is what every team-lock guard
    (`TenderDocumentUploadGuard`, `TenderProductGuard::teamBlocker()`, and the tasks guard) checks — an
    inactive member no longer counts as "on the team" for any of them. `employeeIdsIn()` (every status)
    stays what the duplicate-add check and the Add-members picker use.
  - An employee the guard still counts as **actively** on a team cannot be deleted from HRM
    (`Hrm\EmployeeDeletionGuard`, counted through `ProjectMemberRepository::countForEmployee()`, active
    rows only — a completed task's own `restrictOnDelete` on `employees` protects the historical record
    independently of team membership).
- **Seeing the team** needs only `projects.management.projects.view`. The team permissions are granted to
  `project-manager` by its `projects.` rule and to no other seeded role but `super-admin`.
- **A Completed or Cancelled project's team is read-only**, like the project (`ProjectTeamGuard::closedBlocker()`),
  and so is a **deleted** project's. The buttons are not drawn and the commands refuse with a warning, a
  super admin included. Reopening the project reopens its team.
- **Audit is on the project**, not on the member row ([ARCHITECTURE §9.3](../ARCHITECTURE.md#93-audit-logging)):
  each add, role change, deactivation and activation writes one **`members-changed`** entry on the project —
  *"Project team changed"* in Admin → Audit Log and the project's **History** — listing `Name (EMPLOYEE-ID)
  — role` for everyone it touched (role changes and deactivation/activation list before and after; a
  deactivation naming a successor also names what transferred to them). Permanently deleting a project
  deletes its team (`project_id` cascades), and its `force-deleted` snapshot lists the members.
- **Routes:** `projects.management.{stage}.members.{store,update,deactivate,activate}` at
  `{project}/members[/{member}][/deactivate|activate]`, one set per stage; `{member}` is scoped to
  `{project}`, so another project's member is a 404, and a stale stage, another company's project or a
  deleted project is a 404 too.
- **Demo data:** `DemoProjectDataSeeder` puts up to two other active employees on each new, undeleted demo
  project (roles from `TEAM_ROLES`); a team a person emptied is never refilled.

Tests: `tests/Feature/ProjectManagement/ProjectMemberTest.php` (access, add several, all-or-nothing, each
validation rule, role change, deactivate/activate, the successor transfer, the closed-project rule, 404s,
the details-page props and the private fields that never travel, the manager rule and the employee
deletion guard), `tests/Unit/Commands/ProjectManagement/ProjectMemberCommandsTest.php` and
`tests/Feature/Repositories/ProjectManagement/ProjectMemberRepositoryTest.php`.

#### Tender documents — built

*Built 2026-12-23 (owner).* The checklist of papers a project's tender needs, on the Project Details page
beside the team: each paper has a **name**, a **description**, **remarks**, an **upload deadline**, an
optional **member responsible** for collecting and uploading it, and any number of **files** (images, PDF,
DOCX). It has no screen of its own — it is the *Tender documents* card, one more block of
[`projects/project-details`](#project-details-page), which carries its guide in both languages.

- **A document** (`tender_documents`, company-scoped, [§9.10](../ARCHITECTURE.md#910-multi-company)) is part of
  its project, so it cascades with it and owes no deletion guard of its own. Its **name** is required, up to 150
  characters, trimmed and spaces collapsed, and **unique on the project ignoring case**. The **upload
  deadline** is a required date (a past date is allowed) and may **not be after the project's tender
  submission date** when the project has one. The **responsible member** is optional and must be a member of
  *this* project's team (the manager is not a member — they are always allowed to upload, below).
- **State is derived, never stored:** **Uploaded** once the document has a file; otherwise **Overdue** when
  its deadline has passed; otherwise **Pending**. Removing the last file takes it back to Pending or Overdue.
- **Only while the project is Upcoming.** Add, edit, remove, upload and remove-a-file are refused on every other
  stage (and on a deleted project) with *"Tender documents can be changed only while the project is
  Upcoming."* — `TenderDocumentGuard::stageBlocker()`, a super admin included. The card stays visible and the
  files stay readable and downloadable on every stage; moving the project back to Upcoming makes it writable
  again.
- **Permissions** — `projects.management.tender-documents.{create,update,delete,upload}`. **Seeing** the card,
  **opening** a file and **downloading** it need only `projects.management.projects.view`. `create`, `update`
  and `delete` write the *list* of papers and are permission-only. **`upload`** adds and removes **files** and
  carries a second lock, **`TenderDocumentUploadGuard`**: with someone responsible, only **that member or the
  project's manager**; with nobody responsible, **the manager or any member of the team**. A user is matched to
  the team through the employee their sign-in account is linked to (`employees.user_id`); an account with no
  employee is refused, with *"Only Nadia Islam, who is responsible for this document, or the project manager can change its files."*
  (or *"Only the project manager or a member of the team can change the files of this document."*).
  **A super admin passes this lock** (owner, 2026-12-23 — the first answer had it bind a super admin too, and
  was reversed): they may upload to and remove files from any document of an Upcoming project, whether or not
  they are on the team or linked to an employee, and the History names them as the uploader. The
  Upcoming-only rule still binds them. The project-manager role holds all four through its `projects.` rule; no other seeded role but `super-admin`
  does. The details page sends each document's **`can_upload`** — permission, stage and this guard worked out
  together — so the upload box and the *Remove* button are never offered where the server would refuse.
- **Files** (`tender_document_files`) are **JPG, JPEG, PNG, WebP, PDF or DOCX**, **up to 20 MB each**, up to 10
  per upload, judged by what the file *is* and not by its name (SVG, scripts and text files are refused). They
  are stored on the **private `local` disk** under `tender-documents/{uuid}.{ext}` by
  `Services\ProjectManagement\TenderDocumentStorage` and are never reachable by a plain URL: the original name,
  the served type, the size and the uploader are kept in the row. Upload is all or nothing — if a row cannot
  be written the bytes already stored are deleted.
- **Document viewer** — the shared `components/ui/document-viewer.tsx` ([frontend.md §2](frontend.md#2-primitives--componentsui)):
  a large modal opened from the eye in the *Files* dialog, with **Previous / Next** across the document's
  files and **Download**. An **image** is fitted and can be zoomed (25 % steps) and turned a quarter turn; a
  **PDF** is the browser's own reader in a frame (no dependency); a **DOCX has no preview** — the viewer says so
  and offers the download. It takes only `{url, name, mime}` per file, so later modules reuse it.
- **Two gated read routes per stage:** `…tender-documents/{document}/files/{file}/view` (inline; an image or
  PDF only — a DOCX is refused with 415) and `…/download` (an attachment). Both need the project's `view`
  permission, resolve `{project}` in **any** stage (a file stays readable after the project moves on) and are
  scoped to the document and the company, so another's is a 404. They answer with the stored type,
  `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store` and — inline — a locked-down
  `Content-Security-Policy`.
- **Audit is on the project**, not on the rows ([ARCHITECTURE §9.3](../ARCHITECTURE.md#93-audit-logging)): one
  **`tender-documents-changed`** entry (*"Tender documents changed"*) per add, edit (before and after; saving
  nothing new records nothing), removal (naming its files) and per file upload or removal; plus — **the one read
  the application audits** — **`tender-document-viewed`** and **`tender-document-downloaded`** for every
  view and download, naming the document and the file, because tender papers are confidential.
- **Responsibility and the team:** a member who is responsible for a document **cannot be removed from the
  team** — *"Responsible for 2 tender documents. Reassign them first."*, a `warning`
  (`RemoveProjectMemberCommand`, with `tender_documents.project_member_id` restricting underneath, §9.14).
  Permanently deleting a project deletes its documents (cascade) **and their stored files**, and its
  `force-deleted` snapshot lists the documents.
- **Notifications** (the bell, live through Reverb; best effort, ARCHITECTURE §9.7), to the **responsible member and
  the project manager**, each only through an employee with an **active** sign-in account, and never to the
  person who made the change: a **`TenderDocumentAssigned`** notice when a document is made someone's
  responsibility (on create, or when an edit changes who); and a **daily reminder at 09:00**
  (`tender-documents:send-reminders`, scheduled in `routes/console.php` — the application's first scheduled
  task, so a deployment must run `php artisan schedule:run` every minute) for a document **with no file yet**:
  **three days before** its deadline, **on the day**, and **every day while overdue**, and nothing in
  between. It stops once a file is uploaded, the project leaves Upcoming or is deleted. The manager is reminded
  of unassigned documents too. Both notices open the project's details page on its **Tender documents** tab
  (`?tab=documents`, owner, 2026-12-24).
- **Routes:** `projects.management.{stage}.tender-documents.{store,update,destroy}` at
  `{project}/tender-documents[/{tenderDocument}]`, `….files.{store,destroy}` at `/files[/{file}]`, and the two
  reads `….files.view` and `….files.download`; one set per stage, `{tenderDocument}` scoped to `{project}` and
  `{file}` to the document. The two reads are not screens and are in `config/training.php → ignore_routes`.
- **Demo data — its own seeder:** `Database\Seeders\ProjectManagement\TenderDocumentSeeder` gives every
  **Upcoming, undeleted project that has no tender document yet** — in every company, existing projects
  included — three invented papers: *Trade licence copy* (overdue, and assigned to the project's first team
  member when it has one), *Bank solvency certificate* and *Experience certificates*. **No files** (a seeder
  cannot upload), and deadlines never fall after the project's tender submission date. Run it alone with
  `php artisan db:seed --class="Database\Seeders\ProjectManagement\TenderDocumentSeeder"`;
  `DatabaseSeeder` also calls it outside production, after `DemoProjectDataSeeder`. It is idempotent (a project
  with any document is skipped, so a re-run adds nothing and never touches a started checklist), refuses to
  run in production, and is a console write: unaudited, no actor stamps. Test:
  `tests/Feature/ProjectManagement/TenderDocumentSeederTest.php`.

Tests: `tests/Feature/ProjectManagement/TenderDocumentTest.php` (access per permission, add/edit/remove and
their audit entries, every validation rule, Upcoming-only, who may upload — each case, the super admin
included — the file rules, inline and download reads with their headers and audit entries, the gates and 404s,
the member-removal guard, the force-delete file cleanup, the details-page props and `can_upload`, the
notifications and the reminder's every day-count and stop condition, the schedule),
`tests/Unit/Commands/ProjectManagement/TenderDocumentGuardsTest.php`,
`tests/Unit/Commands/ProjectManagement/ProjectMemberCommandsTest.php` (the removal clause) and
`tests/Feature/Repositories/ProjectManagement/TenderDocumentRepositoryTest.php`.

#### Tender products — built

*Built 2026-12-23 (owner).* The goods a project's tender asks for, on the Project Details page below the
Tender documents: each **line** names a **product**, a **quantity** in a **unit of measure** and — optionally —
an **estimated unit price**, with a **description** (the specification), a **delivery timeline** and
**remarks**. It has no screen of its own — it is the *Tender products* card, one more block of
[`projects/project-details`](#project-details-page), which carries its guide in both languages.

- **A line** (`tender_products`, company-scoped, [§9.10](../ARCHITECTURE.md#910-multi-company)) is part of its
  project, so it cascades with it and owes no deletion guard of its own. **Product** is required — an *active*
  product of the selected company, from Projects → Settings → [Products](#products--built); **Unit** is required
  — an *active* unit from Projects → Settings → [Units of measure](#units-of-measure--built), chosen per line (a
  product has no default unit). A line whose product or unit was deactivated later keeps it on edit and still
  shows it. **The same product may be listed on several lines** (for instance with different specifications);
  there is no uniqueness rule.
- **The product is picked in two steps** *(owner, 2026-12-26)*: a **Product category** first, and only then the
  **Product**, whose combobox is `disabled` until a category is chosen — so nothing is posted for it and the
  server's `required` rule still answers (`disabled` means *absent*,
  [§8.5](../ARCHITECTURE.md#85-selects-are-comboboxes)). Changing the category **clears** the chosen product,
  since it is almost never in the new one. **The category is not stored**: it is always the product's own, and
  `tender_products` gained no column. The categories (active ones only) are shipped with the page as
  `productCategoryOptions`; **the products are fetched per category over the wire** —
  `GET projects/settings/products/options?category=&q=`, this application's first use of `Combobox`'s `searchUrl`
  ([Products](#products--built)) — so the details page no longer carries the company's whole catalogue. Editing a
  line opens on **its own** category, inactive or not, and seeds its own product, which is how an inactive
  product a line already names stays readable even though the lookup no longer returns it.
- **Quantity** is required and greater than zero, with **no more decimals than the chosen unit allows**
  (*pieces* take none, other units up to their own number — [Units](#units-of-measure--built)); it is stored
  to four decimals. **Estimated unit price** is optional, zero or more, **two decimals**, in the project's
  currency (the code is shown beside the field). Quantities and money are decimal strings, never floats.
  **Description**, **delivery timeline** and **remarks** are optional text, up to 2,000 characters each.
- **Totals:** each priced line shows *quantity × unit price* (two decimals) as its **line total**; a line without
  a price adds nothing. The card's footer shows the **total** of the priced lines in the project's currency, and
  hides it while no line has a price. Anyone who can open the project sees the prices.
- **Only while the project is Upcoming.** Add, edit and remove are refused on every other stage (and on a deleted
  project) with *"Tender products can be changed only while the project is Upcoming."* —
  `TenderProductGuard::stageBlocker()`, a super admin included. The card stays visible on every stage; moving the
  project back to Upcoming makes it writable again.
- **Permissions** — `projects.management.tender-products.{create,update,delete}`; **seeing** the card needs only
  `projects.management.projects.view`. Each carries a second lock, **`TenderProductGuard::teamBlocker()`**: the
  actor must be **the project's manager or a member of its team** — matched through the employee their sign-in
  account is linked to (`employees.user_id`); an account with no employee is refused — with *"Only the project
  manager or a member of the team can change the tender products."* **Any member may edit or remove any line**, not
  only their own. **A super admin passes this lock** (as for tender-document files); the Upcoming-only rule still
  binds them. The project-manager role holds all three through its `projects.` rule; no other seeded role but
  `super-admin` does. The details page sends **`tenderProductsMayWrite`** and **`tenderProductsEditable`**, so the
  buttons are never offered where the server would refuse.
- **Adding** is one line per dialog: *Cancel*, *Save & add another* (clears the form and stays open) and *Save &
  close* ([ARCHITECTURE §8.10](../ARCHITECTURE.md#810-a-form-modal-has-three-buttons-and-each-one-means-something)).
- **Audit is on the project**, not on the rows ([ARCHITECTURE §9.3](../ARCHITECTURE.md#93-audit-logging)): one
  **`tender-products-changed`** entry (*"Tender products changed"*) per add, edit (before and after; saving nothing
  new records nothing) and removal, naming the product, quantity and unit.
- **Notifications** (the bell, live through Reverb; best effort, [ARCHITECTURE §9.7](../ARCHITECTURE.md#97-notifications--broadcasting)):
  the **project manager** is told of every add, edit and removal **made by someone else**, only through an
  employee with an **active** sign-in account; nothing when the manager made the change. The notice opens the
  project's details page on its **Tender products** tab (`?tab=products`); the document notices open the
  **Tender documents** tab (`?tab=documents`). A notice sent before 2026-12-24 has no tab and opens Overview.
- **Outward guards** ([§9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)): a **product** or a **unit**
  named by any tender product line cannot be deleted or permanently deleted, one or several at once — *"Used on 3
  tender products. Remove them first."*, a `warning` ([Products](#products--built), [Units](#units-of-measure--built));
  `restrictOnDelete()` underneath. Permanently deleting a project deletes its lines (cascade).
- **Routes:** `projects.management.{stage}.tender-products.{store,update,destroy}` at
  `{project}/tender-products[/{tenderProduct}]`; one set per stage, `{tenderProduct}` scoped to `{project}`, so
  another project's line is a 404. None is a screen.
- **Demo data — its own seeder:** `Database\Seeders\ProjectManagement\TenderProductSeeder` gives every
  **Upcoming, undeleted project that has no tender product yet** two to four invented lines from its own company's
  products and the seeded units. A company with no active product is skipped, and nothing is seeded while no unit is active. Run it alone with
  `php artisan db:seed --class="Database\Seeders\ProjectManagement\TenderProductSeeder"`; `DatabaseSeeder` also
  calls it outside production. Idempotent, a console write (unaudited), refuses to run in production.

Tests: `tests/Feature/ProjectManagement/TenderProductTest.php` (access per permission, add/edit/remove and their
audit entries, every validation rule, Upcoming-only, the team lock — each case, the super admin included — the
details-page props, the 404s, the manager's notifications), `tests/Unit/Commands/ProjectManagement/TenderProductGuardsTest.php`,
`tests/Feature/Repositories/ProjectManagement/TenderProductRepositoryTest.php`,
`tests/Feature/ProjectManagement/TenderProductSeederTest.php`, and — for the outward guards — the Product and Unit
tests and `ProductDeletionGuardTest` / `UnitDeletionGuardTest`.

#### Project tasks — built

*Built 2026-12-26 (owner).* Work a project manager assigns to a member of its team, with a deadline, on
**every phase but Completed or Cancelled** — not Upcoming alone, unlike members, tender documents and
tender products. It has no screen of its own — it is the *Tasks* tab of
[`projects/project-details`](#project-details-page), which carries its guide in both languages.

- **A task** (`project_tasks`, company-scoped, restorable) names an **assignee** — one **active** member
  of the project's own team — a required **name**, an optional **description** and **remarks**, and a
  required **deadline**. The assignee is carried twice: the **live** link (`project_member_id`, cleared
  if the member row were ever removed — in practice a member is only deactivated, never deleted, §9.14)
  and the **durable** record (`assignee_employee_id`, copied at write time), so a completed task still
  names who did it after its member leaves the team. `stage` is stamped from the project's own stage when
  the task is created and never changes.
- **The deadline** cannot be in the past, and — when the project names a start or end date — not outside
  them; `UpdateProjectCommand` carries the mirror rule, so a project's own dates can never be saved in a
  way that strands a task's deadline. Moving a deadline **earlier** is an ordinary edit; moving it
  **later** is an *extension* and needs a reason, kept in the thread. Both task form requests ask
  `ProjectTaskGuard::deadlineBlocker()`, so a refused deadline is shown under its field and the dialog
  keeps what was typed.
- **The lifecycle**: `pending` → the assignee files a **report** — words, files, or both — with
  `…tasks.report`, becoming `submitted`; the **project manager alone** (`ProjectTaskGuard::reviewBlocker()`)
  reviews it with `…tasks.review`, accepting (`completed` — the only status that clears the stage gate
  below) or returning it with a required reason (`returned`, reported again). **A completed task takes
  no further report** (owner, 2026-12-26) — not from anyone, a super admin included — so accepted work
  cannot drift back to `submitted`. **The manager may file a
  report on the assignee's behalf** (work reported verbally still has to reach the thread), and may then
  accept their own submission — there is no second approver, unlike the approvals pattern of
  [ARCHITECTURE §9.11](../ARCHITECTURE.md#911-approvals-planned); both acts are named under the manager in
  the thread.
- **The thread** holds the report, a return's reason, an extension's reason, and ordinary **comments**
  from the manager or any **active** team member (`ProjectTaskGuard::teamBlocker()`; commenting needs no
  permission of its own). Each entry may carry files — the same types and 20 MB cap as tender documents,
  on the same private disk (`ProjectFileStorage`, renamed from `TenderDocumentStorage` when this landed —
  [ARCHITECTURE §3](../ARCHITECTURE.md#3-top-level-layout)) — and an entry may be files-only or body-only,
  never empty. Images and PDFs open in the shared document viewer; a DOCX downloads. **Only a plain
  comment may be deleted**, by its author or the manager; the report, a return's reason and an extension's
  reason are permanent. Reading a task attachment is **not** audited — it is a working file, not the
  confidential tender paper the one audited read ([Tender documents](#tender-documents--built)) stays.
- **Unfinished tasks block a forward stage change** (`ProjectTaskGateGuard`): a move to a stage ranked
  strictly higher (`ProjectStage::rank()`: Upcoming 1, Evaluation 2, Running/On Hold 3, Completed 4,
  Cancelled unranked) is refused while a task of a lower-ranked stage is not `completed`, naming how many
  and where — *"2 open tasks in Evaluation. Complete them first."* Moving backwards, to On Hold, or to
  Cancelled is **never** gated — On Hold shares Running's rank, so pausing cannot be used to slip past it.
  A stage nobody wrote tasks for moves freely. **Binds everyone, a super admin included** — the only way
  past is to complete, reassign or delete the blocking tasks. The *Change stage* dialog greys out the
  stages this would block and says why, as convenience; the server still refuses the same move regardless
  ([ARCHITECTURE §8.3](../ARCHITECTURE.md#83-navigation)).
- **Writable on every stage but Completed or Cancelled**, and never on a deleted project
  (`ProjectTaskGuard::stageBlocker()`), a super admin included.
- **Permissions** — `projects.management.tasks.{create,update,delete,restore,force-delete,report,review}`;
  **seeing** the tab needs only `projects.management.projects.view`. The project-manager role holds all
  seven through its `projects.` rule; the narrow **`project-member`** role ([`admin.md`](admin.md)) holds
  only `report` of these, for an employee's own account (with `tender-documents.upload` beside it).
- **Deleting is restorable**, as the project itself: *Delete* moves a task to its Deleted view, which
  offers *Restore* or *Delete permanently*; a permanent delete removes its thread's files from disk. A
  task has no deletion guard of its own — it is *part of* its project and cascades with it.
- **Audit is on the project**, lifecycle only ([ARCHITECTURE §9.3](../ARCHITECTURE.md#93-audit-logging)):
  one **`tasks-changed`** entry per created, reassigned, extended, submitted, reviewed, deleted, restored,
  permanently deleted task, or a thread file added or removed. Ordinary comments are **not** audited — the
  thread is itself the record — **except deleting one**, which is: a **`task-comment-deleted`** entry
  names the task, who wrote it and the text, because erasing part of an otherwise-unaudited record is the
  one act that has to be traceable.
- **Notifications** (the bell; best effort, [ARCHITECTURE §9.7](../ARCHITECTURE.md#97-notifications--broadcasting)):
  the assignee when assigned or reassigned (a successor taking over a deactivated member's open tasks
  included), the manager when a report is submitted, the assignee when it
  is reviewed — each skipping the actor themselves, each only through an employee with an **active**
  sign-in account — and a **daily reminder** to the assignee *and* the manager while a task is not
  `completed`: three days before its deadline, on the day, then every day overdue
  (`project-tasks:send-reminders`, scheduled at 09:00 beside the tender-document reminder). Notices open
  the details page's **Tasks** tab (`?tab=tasks`).
- **Routes:** `projects.management.{stage}.tasks.{store,update,destroy,restore,force-delete,report,review}`
  at `{project}/tasks[/{task}][/restore|force|report|review]`, one set per stage, `{task}` scoped to
  `{project}`; nested, `….tasks.{task}.comments.{store,destroy}` and the thread's file reads,
  `….comments.{comment}.files.{file}.view|download` — not screens.
- **Demo data — its own seeder:** `Database\Seeders\ProjectManagement\ProjectTaskSeeder` gives every
  **undeleted project with an active team and no tasks yet** two to four invented tasks (a realistic mix
  of statuses, at least one completed and one overdue), deadlines clamped to the project's own dates when
  it has them. Run it alone with
  `php artisan db:seed --class="Database\Seeders\ProjectManagement\ProjectTaskSeeder"`; `DatabaseSeeder`
  also calls it outside production. Idempotent, a console write (unaudited), refuses to run in production.

Tests: `tests/Feature/ProjectManagement/ProjectTaskTest.php` (access per permission, the full lifecycle,
the extension-reason rule, the stage gate, scoping, the details-page props), `tests/Unit/Commands/
ProjectManagement/ProjectTaskCommandsTest.php`, `tests/Feature/Repositories/ProjectManagement/
ProjectTaskRepositoryTest.php` and `tests/Feature/ProjectManagement/ProjectTaskNotificationsTest.php`.

#### Billing method

`App\Enums\ProjectManagement\ProjectBillingMethod` (id `project-billing-method`): **Milestone billing**
(`milestone`) — a fixed amount per milestone, billed when it is complete — and **Time and materials**
(`time-and-materials`) — approved hours at each member's billing rate (§2). Only the choice exists so far.

### Clients — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Clients** (`projects/settings/clients`,
`projects.settings.clients.index`) is the organizations the company runs projects for — and **the ERP's one
customer list**. It was planned as Accounting → Customers; the owner moved it here because Projects
needs a client for every project before Accounting exists. Accounting's invoices will point at the
same rows and add their billing fields (currency, credit terms, receivable account) when Accounting
is built ([`accounting.md`](accounting.md)).

| Column | Rule |
| --- | --- |
| `company_id` | The selected company, stamped on create; never a form field ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)). |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **within the company**, ignoring case, deleted clients included. |
| `name` | Required, up to 150, trimmed and inner spaces collapsed. Unique like the code. |
| `contact_person` | Optional, up to 150, tidied like the name. |
| `phone` | Optional, up to 30: digits, spaces and `+ ( ) -`. No national format — a client may be abroad. |
| `email` | Optional, a valid address, stored lowercase. **Not unique**: two clients may share a group or billing address. |
| `address` | Optional, up to 500. |
| `description` | Optional free text. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive client stays on record but will not be offered for new projects. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Client*). |

- **Company-scoped**, shaped as HRM → Departments: another company's client is a 404; with no
  company selected the page shows the no-company panel and hides **New client**. The same code or
  name in another company is fine.
- **Active / Deleted tabs.** Delete moves a client to Deleted, where it can be restored or deleted
  for good; a deleted client keeps its code and name reserved, and creating a duplicate says to
  restore it instead.
- **Bulk delete** on both tabs ([ARCHITECTURE §8.6](../ARCHITECTURE.md#86-every-list-is-paginated-sortable-and-filtered-per-column)).
- **The list** filters by code (starts with), name, contact person and email (contains), phone
  (starts with) and status; it sorts by code and name.
- **Deletion guard** (since projects, 2026-12-22): a client a project still names — a deleted project
  included — cannot be deleted or permanently deleted: *"Used by 3 projects. Move them to another
  client, or deactivate this client instead."* `projects.client_id` is `restrictOnDelete()`, and
  `ClientDeletionGuard` is injected by the delete and permanent-delete commands (so the two bulk
  verbs too) ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)).
- **Outward guard:** a company that still has clients, deleted ones included, cannot be deleted
  ([`admin.md` §10.1](admin.md#101-the-company-master--admin--companies)).
- **No spreadsheet import** (owner, 2026-11-02): clients are entered by hand, so there is no
  bulk-load path.
- **Roles:** `project-manager` holds every `projects.settings.clients.*` by rule, `viewer` the `.view`; the
  `admin` role holds none (it takes no module prefix).

Tests: `tests/Feature/ProjectManagement/ClientTest.php`. Guide: Projects → Settings → Clients.

### Product categories — built

*Built 2026-11-03 (owner's decisions of that day).* **Projects → Settings → Product Categories**
(`projects/settings/product-categories`, `projects.settings.product-categories.index`, model `ProductCategory`) is the
groups a company's [products](#products--built) are sorted into. **Company-scoped**, shaped
as Clients: each company keeps its own list, and the same code or name in another company is fine.

| Column | Rule |
| --- | --- |
| `company_id` | The selected company, stamped on create; never a form field ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)). `restrictOnDelete()`. |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **within the company**, ignoring case, deleted categories included. |
| `name` | Required, up to 100, trimmed and inner spaces collapsed. Unique like the code. |
| `description` | Optional free text, up to 5000. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive category stays on record but will not be offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Product category*). |

- **Company-scoped**: another company's category is a 404; with no company selected the page shows
  the no-company panel and hides **New product category**.
- **Active / Deleted tabs**, **bulk delete** on both; a deleted category keeps its code and name
  reserved, and creating a duplicate says to restore it instead.
- **The list** shows code, name and status. It filters by code (starts with), name (contains) and
  status; it sorts by code, name, status and created date.
- **Every company starts with a starter set** (owner, 2026-11-03) — the first seeded master kept per
  company ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)). The 13
  categories live in `AddProductCategoryStarterSetCommand::STARTER`: RAW Raw Materials, CONS Consumables, SPARE
  Spare Parts, EQUIP Equipment & Machinery, TOOL Tools, ELEC Electrical, IT IT & Electronics, FURN
  Furniture & Fixtures, STAT Stationery & Office Supplies, PACK Packaging, FIN Finished Goods, SERV
  Services, OTHER Other.
  - `Admin\CreateCompanyCommand` adds them to **every new company**, in the same transaction, each an
    audited create by the person who made the company.
  - `ProductCategorySeeder` (called from `DatabaseSeeder`) **back-fills existing companies**; on a
    fresh install, where no company exists yet, it adds nothing.
  - Both go through `AddProductCategoryStarterSetCommand`, which only **adds**: a starter row
    whose code or name is already taken in the company — a deleted one included, ignoring case — is
    skipped, so re-running never overwrites an edit. Deleted companies are not back-filled.
- **Deletion guard** ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  `products.product_category_id` restricts on delete, and `ProductCategoryDeletionGuard`
  refuses a delete or permanent delete while any product, deleted ones included, is in the category —
  "Used by 3 products. Move them to another category, or deactivate this one instead." as a `warning`
  toast. Bulk delete removes the free categories and names the kept ones. **Deactivating a category in
  use is allowed** (owner, 2026-11-03): its products keep it, new ones cannot choose it.
- **Outward guard:** a company that still has product categories, deleted ones included, cannot be
  deleted ([`admin.md` §10.1](admin.md#101-the-company-master--admin--companies)). Because every
  company made on screen starts with the starter set, **a company is deleted only after its product
  categories are permanently deleted** — the owner's choice (2026-11-03) over removing them with the
  company; deactivating remains the normal way to retire a company.
- **No spreadsheet import** (owner, 2026-11-03): categories beyond the starter set are entered by hand.
- **Roles:** `project-manager` holds every `projects.settings.product-categories.*` by rule — per-company
  data, so no `ROLE_EXCLUSIONS` entry — `viewer` the `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/ProductCategoryTest.php` (and the company-side rules in
`tests/Feature/Admin/CompanyTest.php`). Guide: Projects → Settings → Product categories.

### Products — built

*Built 2026-11-03 (owner's decisions of that day).* **Projects → Settings → Products** (`projects/settings/products`,
`projects.settings.products.index`, model `Product`) is what a company buys, stocks or supplies, each in one of
that company's [product categories](#product-categories--built) — the first table to point at a
category. **Company-scoped**, shaped as Suppliers: each company keeps its own list, and the same code
or name in another company is fine.

| Column | Rule |
| --- | --- |
| `company_id` | The selected company, stamped on create; never a form field ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)). `restrictOnDelete()`. |
| `product_category_id` | **Required** ("The category field is required."), a product category **of the selected company**, active and not deleted to be chosen ("Choose an active product category."); a product whose category was later deactivated keeps it on edit. `restrictOnDelete()`. |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **within the company**, ignoring case, deleted products included. |
| `name` | Required, up to 150, trimmed and inner spaces collapsed. Unique like the code. |
| `description` | Optional free text, up to 5000. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive product stays on record but will not be offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Product*). |

- **Company-scoped**: another company's product is a 404; with no company selected the page shows the
  no-company panel and hides **New product** (a create posted anyway fails on the category, since no
  category belongs to no company).
- **Active / Deleted tabs**, **bulk delete** on both; a deleted product keeps its code and name
  reserved, and creating a duplicate says to restore it instead.
- **The list** shows code, name, category and status. It filters by code (starts with), name
  (contains), category and status (dropdowns); it sorts by code, name, status and created date, by
  code by default — not by category, a joined column.
- **Deletion guard** (owner, 2026-12-23): a product named by a [tender product](#tender-products--built) line
  cannot be deleted or permanently deleted, one at a time or in bulk — *"Used on 3 tender products. Remove them
  first."*, a `warning` (`ProductDeletionGuard`, `restrictOnDelete()` on `tender_products.product_id`).
  Deactivating a product is still allowed: it stops being offered for new lines, and lines that have it keep it.
- **A lookup route, not a screen** *(owner, 2026-12-26)*: `GET projects/settings/products/options?category=&q=`
  (`projects.settings.products.options`) answers `{data: [{value, label, hint}]}` for the tender product
  dialog's second combobox. It returns the **selected company's active, undeleted products of that one
  category**, whose name or code *contains* the term (case-insensitively, a typed `%` or `_` a literal —
  the `ESCAPE '!'` of [§8.6](../ARCHITECTURE.md#86-every-list-is-paginated-sortable-and-filtered-per-column)),
  ordered by name and **capped at 50**. A category of another company is a validation error, not an empty list.
  It is gated by **`projects.management.projects.view`**, not the Products master's own `view`: whoever may open
  a project may pick products for its tender, even if Projects → Settings → Products is closed to them. Declared
  **before** the resource route so `options` is not read as a `{product}`, and listed in
  `config/training.php → ignore_routes` because it is JSON, not a screen.
- **Outward guards:** a category any product is in, deleted products included, cannot be deleted
  ([above](#product-categories--built)); a company that still has products, deleted ones included,
  cannot be deleted ([`admin.md` §10.1](admin.md#101-the-company-master--admin--companies)).
- **No spreadsheet import and no seed** (owner, 2026-11-03): products are entered by hand, and a new
  company starts with none — in production. Outside it, the [demo seeder](#demo-data-development-only)
  adds sample products.
- **Roles:** `project-manager` holds every `projects.settings.products.*` by rule — per-company data, so no
  `ROLE_EXCLUSIONS` entry — `viewer` the `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/ProductTest.php`. Guide: Projects → Settings → Products.

### Supplier categories — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Supplier Categories**
(`projects/settings/supplier-categories`, `projects.settings.supplier-categories.index`) is what kind of supplier each
one is — materials, services, subcontractors, equipment hire and the like. Every supplier is in
exactly one. A class of supplier is not a fact about one company, so the list is **group-wide**: one
list every company shares, with no `company_id` — the third ERP exception to
[ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company), shaped as Tender Types with a
description, and guarded like HRM → Designations.

| Column | Rule |
| --- | --- |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **across the whole table**, ignoring case, deleted categories included. |
| `name` | Required, up to 100, trimmed and inner spaces collapsed. Unique like the code. |
| `description` | Optional free text. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive category is kept by the suppliers already in it but not offered for new ones or for a change of category. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Supplier category*). |

- **Group-wide**: the page works whether or not a company is selected; an edit or delete shows in
  every company.
- **Active / Deleted tabs**, **bulk delete** on both, a deleted category keeps its code and name
  reserved and creating a duplicate says to restore it instead.
- **The list** filters by code (starts with), name (contains) and status; it sorts by code, name,
  status and created date.
- **Deletion guard** ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  `suppliers.supplier_category_id` restricts on delete, and `SupplierCategoryDeletionGuard`
  refuses a delete or permanent delete while any supplier, in any company, deleted ones included, is
  in the category — "Used by 3 suppliers. Move them to another category, or deactivate this one
  instead." as a `warning` toast. Bulk delete removes the free categories and names the kept ones.
  **Deactivating a category in use is allowed** (owner, 2026-11-02).
- **No spreadsheet import and no seed** (owner, 2026-11-02): a handful of rows entered by hand; a new
  installation starts with none, so categories must be made before the first supplier. Outside
  production the [demo seeder](#demo-data-development-only) adds sample categories.
- **Roles:** `project-manager` holds every `projects.settings.supplier-categories.*` by rule — unlike tender
  types, there is no `ROLE_EXCLUSIONS` entry (owner, 2026-11-02, "mapped like Clients") — `viewer` the
  `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/SupplierCategoryTest.php`. Guide: Projects → Settings → Supplier
categories.

### Suppliers — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Suppliers** (`projects/settings/suppliers`,
`projects.settings.suppliers.index`) is the firms the company buys from — and **the ERP's one supplier list**.
It was planned as part of Accounting's payables; the owner placed it here, as with Clients, and
Accounting's bills will point at the same rows and add their own billing fields (currency, payment
terms, payable account) when Accounting phase 2 is built ([`accounting.md`](accounting.md)).

| Column | Rule |
| --- | --- |
| `company_id` | The selected company, stamped on create; never a form field ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)). |
| `supplier_category_id` | **Required**, a group-wide [supplier category](#supplier-categories--built). Must be active and not deleted to be chosen; a supplier whose category was later deactivated keeps it on edit. |
| `country_id` | **Required in the form, nullable in the database** (owner, 2026-12-26 — no backfill, so a supplier created before this field existed reads as a dash until edited). Points at Admin's group-wide [Country](admin.md#11-countries) master; must be active and not deleted to be chosen, widened to the supplier's own current country on edit, as the category above. |
| `code`, `name`, `contact_person`, `phone`, `email`, `address`, `description`, `status` | Exactly as on a [client](#clients--built): code and name unique **within the company**, ignoring case, deleted suppliers included; the email not unique. |
| `tin` | Optional, exactly 12 digits. **Not unique** (owner, 2026-11-02): branches of one firm may share it. |
| `bin` | Optional VAT registration (BIN), up to 20: digits optionally joined by single `-`. Not unique. |
| `trade_license_no` | Optional, up to 50, free text. |
| `bank_name`, `bank_branch`, `bank_account_name` | Optional, up to 150 each, trimmed and inner spaces collapsed. |
| `bank_account_number` | Optional, up to 30: letters, digits, spaces and `-` (an IBAN abroad), stored in capitals. |
| `bank_routing_number` | Optional, up to 20 digits. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Supplier*). |

- **One bank account per supplier** (owner, 2026-11-02), held as columns on the row; the bank
  details, address, description and trade licence are read in the form, not the list.
- **Company-scoped**, shaped as Clients: another company's supplier is a 404; with no company
  selected the page shows the no-company panel and hides **New supplier**.
- **Active / Deleted tabs**, **bulk delete** on both, a deleted supplier keeps its code and name
  reserved.
- **The list** shows code, name, category, country, contact person, phone, email, TIN, BIN,
  certifications and status. It filters by code, phone, TIN and BIN (starts with), name, contact
  person and email (contains), category, country, certification and status (dropdowns); it sorts by
  code and name.
- **No deletion guard yet on the supplier itself**: nothing points at a supplier row until
  Accounting's bills (or Projects' purchases) are built; that table adds `supplier_id` with
  `restrictOnDelete()` and a `SupplierDeletionGuard`.
- **Outward guards:** a company that still has suppliers, deleted ones included, cannot be deleted
  ([`admin.md` §10.1](admin.md#101-the-company-master--admin--companies)); a category suppliers use
  cannot be deleted (above); a **country** a supplier names, and a **certification** a supplier
  holds, cannot be deleted either (below).
- **No spreadsheet import** (owner, 2026-11-02): suppliers are entered by hand.
- **Roles:** `project-manager` holds every `projects.settings.suppliers.*` by rule, `viewer` the `.view`; the
  `admin` role holds none.

#### Held certifications

*Built 2026-12-26 (owner's decisions of that day).* A supplier may hold any number of catalogue
[certifications](#certifications--built) — ISO 9001, amfori BSCI, CE, the BSTI mark and the like —
each with its own certificate number, issue and expiry dates, remarks and any number of scanned
files. This is the table `ARCHITECTURE.md` §5 had already promised: *"a held certificate, with its
number and expiry, will be a table of its own pointing here."*

- **Managed from a Certifications dialog, not the supplier form.** The suppliers list gained a
  **Certifications** column: the comma-separated codes a supplier holds, an expired one marked in a
  warning tone. **The codes cell is the dialog's trigger** — a new interaction here, clicking it opens
  the modal; a supplier holding none shows a dash instead, nothing to click. The supplier's own
  create/edit form gained **only** the Country field (above); it carries no certification ladder —
  one writer per table ([ARCHITECTURE §8.9](../ARCHITECTURE.md#89-a-details-page-shows-one-record-and-everything-done-to-it)).
- **One row per certification per supplier** (`unique(supplier_id, certification_id)`): a supplier
  cannot hold the same catalogue certification twice. Adding, editing and removing a row is a nested
  form dialog on top of the Certifications modal, in the tender-document shape
  ([ARCHITECTURE §8.11](../ARCHITECTURE.md#811-nested-dialogs), extended here to a nested *form*
  dialog, not only a nested confirmation).
- **The certification is picked in two steps**, category then certification, cascading **entirely on
  the client** — the one deliberate departure from the usual `searchUrl` combobox
  ([ARCHITECTURE §8.5](../ARCHITECTURE.md#85-selects-are-comboboxes)): the certification catalogue is
  short and group-wide, and the list's own filter cell needs the whole catalogue anyway, so the page
  ships `certificationCategories` and `certifications` as props rather than a live search endpoint.
- **Expiry is optional** — a blank expiry date reads as "does not expire". An expired row is marked in
  the list cell and in the dialog; **nothing is reminded or notified about it** — it is shown, not
  chased.
- **Files are several per row**, mirroring a tender document's own files exactly: image, PDF or DOCX,
  up to 20 MB each, stored on the same private `local` disk
  (`ProjectFileStorage::SUPPLIER_CERTIFICATIONS_DIRECTORY`), opened through the same gated
  view/download routes and the same document viewer.
- **Audit:** a held certification and its files are *part of* the supplier, not `Auditable`
  themselves — every add, edit, removal, upload and file removal writes one
  `certifications-changed` entry **on the supplier's own history**, naming what changed, as a
  [project's team or tender checklist](#management--projects--built) does on the project
  ([ARCHITECTURE §9.3](../ARCHITECTURE.md#93-audit-logging)). **Viewing or downloading a certificate
  file is also recorded** — `supplier-certificate-viewed` / `supplier-certificate-downloaded` — the
  **second** read the application audits (the first being a tender document's own files), because a
  certificate is as confidential as a tender paper.
- **Permissions:** no permission of its own. Reading needs only `projects.settings.suppliers.view`,
  every write needs `projects.settings.suppliers.update` — holding a certification is a fact about the
  supplier, not a separate resource.
- **Deletion guards, both new** ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  - A **country** a supplier names cannot be deleted or permanently deleted:
    *"One supplier belongs to this country. Deactivate the country instead, or move that supplier to
    another country first."* (`CountryDeletionGuard`, counted through `SupplierRepository::countInCountry()`,
    scope removed — every company's suppliers count). See [`admin.md` §11](admin.md#11-countries).
  - A **certification** a supplier holds cannot be deleted or permanently deleted:
    *"Held by one supplier. Remove it from that supplier, or deactivate this one instead."*
    (`CertificationDeletionGuard`, counted through `SupplierCertificationRepository::countForCertification()`,
    scope removed).
  - Both guards sit on the single-row delete and permanent-delete commands only; the matching bulk
    commands delegate to them row by row and need no guard parameter of their own.
- **Permanently deleting a supplier** sweeps its certificate files off disk first (their database rows
  cascade with the supplier) — `ForceDeleteSupplierCommand` collects every path through
  `SupplierCertificationFileRepository::pathsForSupplier()` before the row goes, the same reasoning a
  project's force-delete already applies to its tender document files.
- **Demo data**: the [demo seeder](#demo-data-development-only) gives each demo supplier a country
  and two or three certifications with a mix of expiries, one deliberately lapsed, and no files.

Tests: `tests/Feature/ProjectManagement/SupplierTest.php`,
`tests/Feature/ProjectManagement/SupplierCertificationTest.php`,
`tests/Feature/Repositories/ProjectManagement/SupplierCertificationRepositoryTest.php`,
`tests/Unit/Commands/ProjectManagement/SupplierCertificationCommandsTest.php`,
`tests/Unit/Commands/Admin/CountryDeletionGuardTest.php`,
`tests/Unit/Commands/ProjectManagement/CertificationDeletionGuardTest.php`. Guide: Projects →
Settings → Suppliers.

### Tender types — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Tender Types**
(`projects/settings/tender-types`, `projects.settings.tender-types.index`) is how a project was procured — open
tendering, limited tendering, request for quotation, direct procurement and the like. A procurement
method is a classification, not a fact about one company, so the list is **group-wide**: one list
every company shares, with no `company_id` — the second ERP exception to
[ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company), shaped as HRM → Designations.

| Column | Rule |
| --- | --- |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **across the whole table**, ignoring case, deleted tender types included. |
| `name` | Required, up to 100, trimmed and inner spaces collapsed. Unique like the code. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive tender type stays on record but will not be offered for new projects. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Tender type*). |

- **Group-wide**: the page works whether or not a company is selected, and every company sees the
  same rows — an edit or delete shows in all of them.
- **Active / Deleted tabs.** Delete moves a tender type to Deleted, where it can be restored or
  deleted for good; a deleted tender type keeps its code and name reserved, and creating a duplicate
  says to restore it instead.
- **Bulk delete** on both tabs ([ARCHITECTURE §8.6](../ARCHITECTURE.md#86-every-list-is-paginated-sortable-and-filtered-per-column)).
- **The list** filters by code (starts with), name (contains) and status; it sorts by code, name,
  status and created date, by code by default.
- **Deletion guard** (since projects, 2026-12-22): a tender type a project still names — a deleted
  project included, in any company, because the list is group-wide — cannot be deleted or
  permanently deleted: *"Used by one project. Move it to another tender type, or deactivate this one
  instead."* `projects.tender_type_id` is `restrictOnDelete()`, and `TenderTypeDeletionGuard` is
  injected by the delete and permanent-delete commands
  ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)).
- **No spreadsheet import and no seed** (owner, 2026-11-02): the list is a handful of rows entered by
  hand, so there is no bulk-load path, and a new installation starts with none. Outside production
  the [demo seeder](#demo-data-development-only) adds sample tender types.
- **Roles:** `project-manager` holds `projects.settings.tender-types.{view,create,update}` but not
  `delete`, `restore` or `force-delete` (`ROLE_EXCLUSIONS`, owner, 2026-11-02): the list is shared by
  every company, so removing a tender type stays with super-admin — the rule HR officers follow for
  designations. `viewer` holds the `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/TenderTypeTest.php`. Guide: Projects → Settings → Tender types.

### Units of measure — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Units of Measure**
(`projects/settings/units`, `projects.settings.units.index`, model `Unit`) is what a quantity is counted in — pieces,
kilograms, square metres, hours, lump sum and the like — for the BOQ, budget and bill lines that will
point at it. A kilogram is the same in every company, so the list is **group-wide**: one list every
company shares, with no `company_id` — the fourth ERP exception to
[ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company), shaped as Tender Types. Units are not
grouped by what they measure, so there are no conversions between them (owner, 2026-11-02).

| Column | Rule |
| --- | --- |
| `code` | Required, up to 20, letters and digits joined by single `-`/`_`, stored in capitals. Unique **across the whole table**, ignoring case, deleted units included. |
| `name` | Required, up to 100, trimmed and inner spaces collapsed. Unique like the code. |
| `symbol` | Optional, up to 10 — the printed form (`kg`, `m²`). Trimmed only, case kept; **may repeat**. |
| `decimal_places` | Required, 0–6, default 2 — how many decimals a quantity in the unit takes (PCS 0, KG 3). The quantity fields that point at a unit will validate against it. |
| `description` | Optional, up to 255. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive unit stays on record but will not be offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Unit*). |

- **Group-wide**: the page works whether or not a company is selected, and every company sees the
  same rows — an edit or delete shows in all of them.
- **Active / Deleted tabs**, bulk delete on both, and a deleted unit keeps its code and name reserved,
  exactly as tender types.
- **The list** filters by code (starts with), name and symbol (contains) and status; it sorts by code,
  name, symbol, decimal places, status and created date, by code by default.
- **Seeded** (owner, 2026-11-02; [ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  `Database\Seeders\ProjectManagement\UnitSeeder`, called from `DatabaseSeeder`, adds 27 standard
  units — PCS, NOS, SET, PAIR, DOZEN, BOX, BAG, ROLL, LS, G, KG, TON, MM, CM, M, KM, RFT, SQM, SFT, CUM,
  ML, L, HR, DAY, WEEK, MONTH, YEAR — each with its symbol and decimal places. Like `CountrySeeder` it
  only adds: a unit whose code or name is taken, a deleted one included, is skipped, so edits are never
  overwritten.
- **No spreadsheet import** (owner, 2026-11-02): units beyond the seeded set are added by hand.
- **Deletion guard** (owner, 2026-12-23): a unit named by a [tender product](#tender-products--built) line
  cannot be deleted or permanently deleted, one at a time or in bulk — *"Used on 3 tender products. Remove them
  first."*, a `warning` (`UnitDeletionGuard`, `restrictOnDelete()` on `tender_products.unit_id`). A quantity on a
  line may carry only as many decimals as its unit's **decimal places**.
- **Roles:** as tender types — `project-manager` holds `projects.settings.units.{view,create,update}` but not
  `delete`, `restore` or `force-delete` (`ROLE_EXCLUSIONS`); `viewer` holds the `.view`; the `admin`
  role holds none.

Tests: `tests/Feature/ProjectManagement/UnitTest.php`. Guide: Projects → Settings → Units of measure.

### Certification categories — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Certification Categories**
(`projects/settings/certification-categories`, `projects.settings.certification-categories.index`, model
`CertificationCategory`) groups the certifications below — quality management, environmental,
social compliance, textile & apparel, steel & metals, pipes & plastics and the like. **Group-wide**
(the fifth ERP exception to [ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)), and shaped
exactly as Supplier Categories: `code` (up to 20) and `name` (up to 100) each unique across the table,
ignoring case, deleted categories included; optional `description`; `status`; restorable with
Active / Deleted tabs and bulk delete on both; audited as *Certification category*.

- **Deletion guard** ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)):
  `CertificationCategoryDeletionGuard` refuses to delete — or permanently delete — a
  category any certification uses, deleted certifications included ("Used by 3 certifications. Move
  them to another category, or deactivate this one instead.", a warning toast). Bulk delete deletes
  the free ones and names the rest. Deactivating a category in use is allowed: its certifications
  keep it, new ones cannot choose it.
- **Seeded**: `CertificationCategorySeeder` adds 16 categories — QMS, EMS, OHS, ISMS, ENMS, FSMS, LAB,
  SOC, TXT, ELEC, STEEL, PIPE, MACH, RADAR, NAT (BSTI/BDS), OTHER — skipping any whose code or name is
  taken, as `UnitSeeder`.
- **No spreadsheet import.** **Roles:** as tender types — `project-manager` holds
  `projects.settings.certification-categories.{view,create,update}` but not `delete`, `restore` or
  `force-delete` (`ROLE_EXCLUSIONS`); `viewer` holds the `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/CertificationCategoryTest.php`. Guide: Projects → Settings →
Certification categories.

### Certifications — built

*Built 2026-11-02 (owner's decisions of that day).* **Projects → Settings → Certifications**
(`projects/settings/certifications`, `projects.settings.certifications.index`, model `Certification`) is a **catalogue
of standards** — ISO 9001, ISO 14001, amfori BSCI, OEKO-TEX, CE, the BSTI mark — that a supplier may
hold or a tender may demand. A row is a standard, **not a certificate someone holds**: a held
certificate, with its number, issuer and expiry, is its own table pointing here —
[a supplier's held certifications](#held-certifications), built 2026-12-26. **Group-wide** (the
sixth ERP exception to §9.10), shaped as Tender Types with a required category as Suppliers have.

| Column | Rule |
| --- | --- |
| `certification_category_id` | Required ("The category field is required." — the request names the field *category*); an **active** category to be chosen, though a certification keeps a category that was deactivated later. `restrictOnDelete()`. |
| `code` | Required, up to 30, letters and digits joined by single `-`/`_`, stored in capitals (`ISO9001-2015`). Unique **across the whole table**, ignoring case, deleted certifications included. |
| `name` | Required, up to 150, trimmed and inner spaces collapsed. Unique **per version**, ignoring case, deleted certifications included: ISO 9001 2008 and 2015 are two rows. A blank version counts as one edition, so two unversioned rows of one name clash (the request enforces this; the `(name, version)` unique index cannot, since NULLs differ). |
| `issuing_body` | Optional, up to 150, free text (ISO, amfori, BSTI). |
| `version` | Optional, up to 20, trimmed (`2015`, `2014/68/EU`). |
| `description` | Optional, up to 5000. Shown in the form, not the list. |
| `status` | `A` / `I`. An inactive certification stays on record but will not be offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Certification*). |

- **The list** filters by code and version (starts with), name and issuing body (contains), category
  (a combobox) and status; it sorts by code, name, issuing body, version, status and created date —
  not by category, a joined column.
- **Seeded**: `CertificationSeeder`, after `CertificationCategorySeeder`, adds 48 standards — the ISO
  management systems (9001, 14001, 45001, 27001, 50001, 22000, 17025) and HACCP; garment and textile
  schemes (SA8000, amfori BSCI, WRAP, SMETA, OEKO-TEX 100, GOTS, GRS, OCS, bluesign, Higg FEM);
  electrical (CE, UL, RoHS, IEC 60947, IEC 61439, ISO/IEC 17065); steel and plain sheets (ISO 1461,
  ASTM A615, BS 4449, ISO 3834, AWS D1.1, ASTM A653, JIS G3302, EN 10346); pipes and plastics (ISO
  4427, ISO 1452, ASTM D3035, ISO 15874); machinery (ASME U, PED, ISO 12100, API Q1); radar and
  telecom (ITU-R M.1371, IEC 62388, IEC 60945, FCC, AS9100); and the BSTI mark with BDS ISO 9001 and
  14001. It skips a row whose code, or name in that version, is taken, and a row whose category code
  is gone.
- **No spreadsheet import** (owner, 2026-11-02): standards beyond the seeded set are added by hand.
- **Deletion guard** (since [Suppliers' held certifications](#held-certifications), 2026-12-26 — the
  first table with a `certification_id`): a certification a supplier holds, deleted suppliers
  included, cannot be deleted or permanently deleted — *"Held by one supplier. Remove it from that
  supplier, or deactivate this one instead."* `supplier_certifications.certification_id` is
  `restrictOnDelete()`, and `CertificationDeletionGuard` is injected by the delete and
  permanent-delete commands only.
- **Roles:** as tender types — `project-manager` holds `projects.settings.certifications.{view,create,update}`
  only; `viewer` the `.view`; `admin` none.

Tests: `tests/Feature/ProjectManagement/CertificationTest.php`. Guide: Projects → Settings → Certifications.

### Verification items — built

*Built 2026-11-03 (owner's decisions of that day).* **Projects → Settings → Verification Items**
(`projects/settings/verification-items`, `projects.settings.verification-items.index`, model `VerificationItem`) is a
company's reusable list of things it checks. **What will use an item is still the owner's to
name**; for now it is a plain master. **Company-scoped**, shaped as Product Categories but **with no
code** (the owner asked for a name, description and status only): each company keeps its own list,
and the same name in another company is fine.

| Column | Rule |
| --- | --- |
| `company_id` | The selected company, stamped on create; never a form field ([ARCHITECTURE §9.10](../ARCHITECTURE.md#910-multi-company)). `restrictOnDelete()`. |
| `name` | Required, up to 100, trimmed and inner spaces collapsed. Unique **within the company**, ignoring case, deleted items included — the item's only key. |
| `description` | Optional free text, up to 5000. Shown in the form, not the list. |
| `status` | `A` / `I` ([§9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). An inactive item stays on record but will not be offered for new entries. |
| `inserted_by`, `last_updated_by`, timestamps, `deleted_at` | The usual actor stamps; restorable. Every change is in the audit trail (record type *Verification item*). |

- **Company-scoped**: another company's item is a 404; with no company selected the page shows the
  no-company panel and hides **New verification item**.
- **Active / Deleted tabs**, **bulk delete** on both; a deleted item keeps its name reserved, and
  creating a duplicate says to restore it instead.
- **The list** shows name and status. It filters by name (contains) and status; it sorts by name,
  status and created date.
- **No starter set** — the list starts empty (the development-only
  [demo seeder](#demo-data-development-only) adds sample items).
- **No deletion guard yet**: nothing points at an item. The first table with a
  `verification_item_id` adds `restrictOnDelete()` and a `VerificationItemDeletionGuard`
  clause ([ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards)).
- **Outward guard:** a company that still has verification items, deleted ones included, cannot be
  deleted ([`admin.md` §10.1](admin.md#101-the-company-master--admin--companies)).
- **No spreadsheet import** (owner, 2026-11-03): items are entered by hand, so there is no bulk-load
  path.
- **Roles:** `project-manager` holds every `projects.settings.verification-items.*` by rule — per-company
  data, so no `ROLE_EXCLUSIONS` entry — `viewer` the `.view`; the `admin` role holds none.

Tests: `tests/Feature/ProjectManagement/VerificationItemTest.php` (and the company-side rule in
`tests/Feature/Admin/CompanyTest.php`). Guide: Projects → Settings → Verification items.

### Demo data (development only)

*Added 2026-12-22 (owner).* `Database\Seeders\ProjectManagement\DemoProjectDataSeeder` fills the setup
lists with **invented** rows so the screens can be tried: group-wide, 8 supplier categories and 6
tender types; for **every existing company**, the 13-row product-category starter set (the same
`AddProductCategoryStarterSetCommand`, so a company that predates it gets it back-filled), 10 clients,
10 products spread over the starter categories, 10 suppliers spread over the supplier categories —
**each given a country and 2–3 [held certifications](#held-certifications)** with a mix of expiries,
one deliberately lapsed, no files (owner, 2026-12-26) — and
9 verification items, and **19 projects — three in each of the six Management lists** (Upcoming,
Evaluation, Running, On Hold, Completed, Cancelled), plus one soft-deleted Running project for the Deleted
tab (owner, 2026-12-22). A few rows in each list are **Inactive** (to try the status filter), and a few
clients and suppliers carry only their required fields. Every name, address, phone,
TIN/BIN and bank detail is made up and organization-neutral
([ARCHITECTURE §1](../ARCHITECTURE.md#1-what-this-application-is)).

- **Development only.** `DatabaseSeeder` calls it beside `DemoUserSeeder`, inside the
  `! app()->isProduction()` guard, so `migrate:fresh --seed` fills it and production never does. It is
  **not** one of the seeded masters of [ARCHITECTURE §9.14](../ARCHITECTURE.md#914-master-data-and-deletion-guards):
  those are standard lists every installation needs; this is sample data.
- **Idempotent and additive**, like `UnitSeeder`: a row whose code or name is already taken (per company
  for the company-scoped lists, anywhere for the group-wide ones, a deleted row included, ignoring
  case) is skipped, so a re-run never overwrites an edit. A product or supplier whose category is
  missing or inactive is skipped. With no company, only the two group-wide lists are filled.
- **Demo projects** mix both billing methods and the BDT, USD, EUR and GBP currencies, with and without a
  tender type (a tendered one also has the three [tender fields](#tender-fields), its security 2% of the
  budget), dates (relative to the day it runs) and budget. A project needs a manager, so each is given one
  of the company's **active employees, in turn**; **a company with no active employee gets no projects**
  (create employees first, then re-run). A project is matched by name per company, so a re-run adds none.
  Codes use the app's own `{COMPANY}-PRJ-{YYYY}-{0001}` scheme and continue after the highest number the
  company already holds this year, deleted rows counted, so the next project made on screen follows on.
  Rows naming an inactive client or tender type are never used, as the form would not offer them.
- **Demo tender documents** are a seeder of their own, `TenderDocumentSeeder`
  ([Tender documents](#tender-documents--built)); `DatabaseSeeder` runs it right after this one.
- **Demo tender products** are a seeder of their own, `TenderProductSeeder`
  ([Tender products](#tender-products--built)); `DatabaseSeeder` runs it after the tender documents.
- **A console write**: no audit rows and no `inserted_by` (§9.3). Run it alone with
  `php artisan db:seed --class="Database\Seeders\ProjectManagement\DemoProjectDataSeeder"`.

Tests: `tests/Feature/ProjectManagement/DemoProjectDataSeederTest.php`. No screen changes, so no guide
changes.

### Project stages

*Built 2026-11-02 as `App\Enums\ProjectManagement\ProjectStage` (id `project-stage`); used by the
projects table since 2026-12-22 ([above](#projects--built)).* The organizations using Nexora deliver projects for client
companies, and every project passes through these stages (owner, 2026-11-02):

| Stage | Stored | Means |
| --- | --- | --- |
| Upcoming | `upcoming` | A lead has been noted. **Every project starts here.** |
| Evaluation | `evaluation` | Being assessed or quoted before a contract, waiting for the client's decision. |
| Running | `running` | Contracted and in delivery. |
| On Hold | `on-hold` | Paused, by the client or the organization. |
| Completed | `completed` | Delivered. *Closed.* |
| Cancelled | `cancelled` | The bid was lost or the project was abandoned. *Closed.* |

- **One stage at a time.** A project is always in exactly one stage. The usual path is
  Upcoming → Evaluation → Running → Completed, but a project may move from any stage to any other,
  forward or back.
- **Reopening is a separate permission.** Moving a project *out* of a closed stage (Completed or
  Cancelled) needs `projects.management.projects.reopen` ([§6](#6-draft-permission-catalogue)), on top
  of `change-stage`. The guard lives in `ChangeProjectStageCommand`; the enum only answers `isClosed()`.
  A closed project is also read-only until it is reopened.
- **Stage is not the Active/Inactive status.** A project also carries the standard status flag
  ([ARCHITECTURE §9.3.1](../ARCHITECTURE.md#931-activeinactive-status)). Inactive *archives* a
  project at any stage: it is kept and still reported on, but no longer offered when logging hours,
  assigning tasks or raising billing. Cancelled is the business outcome. The two are independent.

### Billing rate and cost rate

These are two different numbers (owner, 2026-10-28):

- The **billing rate** is what the customer pays per hour. It is set by the contract, so it lives on the
  **project member**.
- The **cost rate** is what an hour of that person costs the company. It is the same on every
  project, so it lives on the **Employee** in HRM: entered by hand for now, and calculated by payroll
  in HRM phase 2.

For example, Karim (Senior Developer, BDT 80,000 a month ≈ BDT 455 an hour) logs 10 hours on project
A at USD 25/h and 10 hours on project B at USD 30/h. A bills USD 250 and B bills USD 300, and both
cost BDT 4,550.

## 5. Workflows and approvals

Approvals follow the ERP-wide pattern ([ARCHITECTURE §9.11](../ARCHITECTURE.md#911-approvals-planned)):
a status of draft → submitted → approved or rejected, an `.approve` permission, and a guard in the
approving command that stops anyone approving their own record.

- **Timesheets.** An employee who has a linked sign-in logs their **own** hours. A holder of
  `projects.timesheets.manage` logs hours **on behalf of** any member, which covers the many
  employees who never sign in. Hours are submitted, then approved by the project manager or a holder
  of `projects.timesheets.approve`. Only approved hours can be billed, and billed hours are locked.
- **Milestones.** A milestone is marked complete; under milestone billing that raises a billing
  request for its amount.
- **Billing requests.** These are raised from an approved milestone, or from a selection of approved,
  unbilled hours (summed per member at their billing rate). They wait as **ready to invoice**.
  Accounting creates the invoice, and the request becomes **invoiced** and is locked.

## 6. Draft permission catalogue

*Draft — not seeded*, except `projects.management.projects.*` (the eight actions below), `projects.management.members.{create,update,deactivate,activate}`, `projects.management.tender-documents.{create,update,delete,upload}`, `projects.management.tender-products.{create,update,delete}`, `projects.management.tasks.{create,update,delete,restore,force-delete,report,review}`, `projects.settings.clients.*`, `projects.settings.product-categories.*`, `projects.settings.products.*`, `projects.settings.supplier-categories.*`,
`projects.settings.suppliers.*`, `projects.settings.tender-types.*`, `projects.settings.units.*`,
`projects.settings.certification-categories.*` and `projects.settings.certifications.*`
(`{view,create,update,delete,restore,force-delete}` each), which shipped with their screens ([§4](#4-main-entities)). Names follow `{module}.{resource}.{action}`, with `settings` added before the resource of a setup list ([ARCHITECTURE
§6.2](../ARCHITECTURE.md#62-routes-and-permissions)). Each is added to `RolePermissionSeeder::CATALOGUE`
and `PermissionDescriptions` when its screen is built.

| Permission | Allows |
| --- | --- |
| `projects.settings.clients.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's clients |
| `projects.settings.product-categories.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's product categories |
| `projects.settings.products.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's products |
| `projects.settings.supplier-categories.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the supplier categories every company shares |
| `projects.settings.suppliers.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's suppliers |
| `projects.settings.tender-types.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the tender types every company shares |
| `projects.settings.units.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the units of measure every company shares |
| `projects.settings.certification-categories.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the certification categories every company shares |
| `projects.settings.certifications.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the catalogue of certifications every company shares |
| `projects.settings.verification-items.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's verification items |
| `projects.management.projects.{view,create,update,delete,restore,force-delete}` | **Built.** Manage the selected company's projects — one set behind all six stage lists |
| `projects.management.projects.change-stage` | **Built.** Move projects between stages, singly or ticked together |
| `projects.management.projects.reopen` | **Built.** Also needed to move a project out of Completed or Cancelled ([§4](#project-stages)) |
| `projects.management.members.create` | **Built.** Add one or several employees, each with a role, to a project's team |
| `projects.management.members.update` | **Built.** Change a team member's role on the project |
| `projects.management.members.deactivate` | **Built** (owner, 2026-12-26, replacing `.delete`). Deactivate a member, transferring any open task or tender-document responsibility to a chosen successor |
| `projects.management.members.activate` | **Built** (owner, 2026-12-26). Bring a deactivated member back |
| `projects.management.tender-documents.{create,update,delete}` | **Built.** Add, edit and remove the papers on a project's tender checklist (Upcoming only) |
| `projects.management.tender-documents.upload` | **Built.** Add and remove a document's files — also needs to be the responsible member or the manager. Held by `project-member` too (owner, 2026-12-26), so the person made responsible can upload |
| `projects.management.tender-products.{create,update,delete}` | **Built.** Add, edit and remove the lines of a project's tender product list (Upcoming only) — also needs to be the project manager or a team member (a super admin passes) |
| `projects.management.tasks.{create,update,delete,restore,force-delete}` | **Built** (owner, 2026-12-26). Add, edit, delete and restore tasks — every stage but Completed or Cancelled |
| `projects.management.tasks.report` | **Built.** File a task's report — the assignee, or the manager on their behalf |
| `projects.management.tasks.review` | **Built.** Accept or return a task's report — the project manager alone |
| `projects.milestones.{view,create,update,delete}` | Manage milestones |
| ~~`projects.tasks.{view,create,update,delete}`~~ | Superseded 2026-12-26 by `projects.management.tasks.*` above — tasks landed under Management, not as a module-root permission, and with `report`/`review` instead of a bare `view` |
| ~~`projects.members.{view,manage}`~~ | Superseded 2026-12-23 by the `projects.management.members.*` permissions above; who may set a billing rate will be named when billing is built |
| `projects.timesheets.view` | See timesheets beyond one's own |
| `projects.timesheets.manage` | Log hours on behalf of any member |
| `projects.timesheets.approve` | Approve or reject submitted hours |
| `projects.billing-requests.{view,create,cancel}` | Raise and cancel billing requests |
| `projects.reports.view` | Budget against actual |

## 7. Links to other modules

| Module | Projects uses | Projects provides |
| --- | --- | --- |
| Admin | Companies, user↔company access | — |
| HRM | Employees (members, project managers), the employee **cost rate** | — |
| Accounting | Currencies | **Clients** (the one customer list), **Suppliers** (the one supplier list, for bills), billing requests → invoices. Later, project cost as a draft voucher ([ARCHITECTURE §9.12](../ARCHITECTURE.md#912-posting-to-the-ledger-planned)) |

## 8. Open decisions

- *Settled 2026-12-22:* moving a project between stages is its own permission (`change-stage`, with
  `reopen` to leave a closed stage), and the audit trail is the stage history — no history table.
- The badge colour of each stage on the board (the lists have no stage badge: the list is the stage).
- *Settled 2026-12-26:* any active team member (and the manager) sees every task of the project on its
  Tasks tab — seeing it needs only `projects.management.projects.view` — not only their own; the
  per-task `report`/`review` permissions decide who may *act*, not who may *see* (§4). There is no
  cross-project "my tasks" list yet; a task notification links straight to its project's Tasks tab.
- Who can see the cost rate and the profitability report? This is salary-derived data, so the
  likely answer is a separate permission.
- Billing-request numbering: the format, and whether it is per company. (Project numbers are settled:
  `{COMPANY}-PRJ-{YYYY}-{0001}`, [§4](#projects--built).)
- Is there a weekly timesheet lock, and how late can hours be logged?
- Does a project in a foreign currency convert its budget into BDT for reporting? This depends on
  Accounting's exchange-rate source.
