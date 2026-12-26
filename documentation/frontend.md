# Frontend — Reference

> **Scope.** The UI standards every screen follows and the components that implement them. The rules
> themselves are recorded in [`ARCHITECTURE.md` §8](../ARCHITECTURE.md#8-frontend-wiring); this file is
> the working guide. Stack: Inertia v3, React 19 (React Compiler), TypeScript, Tailwind 4, daisyUI 5.

## 1. Styling

- **daisyUI owns the palette.** Use its semantic classes (`btn`, `badge`, `alert`, `table`, `tabs`,
  `toggle`, `file-input`) and colours (`bg-base-100`, `text-base-content`, `text-primary`,
  `border-base-300`, `text-error`). **Never hard-code a colour** — every theme, dark ones included,
  must work.
- `cn()` (`lib/utils.ts`) merges classes with a daisyUI-aware `tailwind-merge`
  (`lib/daisy-class-groups.ts`), so `cn('btn-primary', 'btn-ghost')` keeps only the last variant.
- **Dates and times render through `formatDateTime()`** (`lib/utils.ts`), one fixed `en-GB` format
  (`08/11/2026, 10:16:48`, day first, 24-hour). Never call a bare `toLocaleString()`: the SSR server
  and the browser pick different locales and React's hydration fails (owner, 2026-11-08).
- Tables are `table table-sm` inside `overflow-x-auto rounded-box border border-base-300/70`; column
  dividers are global (`app.css`).
- Form layouts in dialogs use `field-grid` (+ `field-wide`, `field-span-2..4`).

## 2. Primitives — `components/ui/`

| Component | Notes |
| --- | --- |
| `button` | cva over `btn`; `variant` (default/secondary/outline/ghost/destructive/link), `size` (default/sm/lg/icon), `asChild` |
| `input`, `label`, `checkbox`, `separator`, `skeleton`, `spinner`, `alert`, `card`, `avatar`, `breadcrumb` | thin daisyUI wrappers |
| `dialog` | native `<dialog>`; no backdrop/Escape dismissal; X always shown; children unmount on close |
| `sheet` | the same primitive placed at an edge (mobile sidebar) |
| `dropdown-menu` | popover API, light-dismiss |
| `combobox` | downshift; single or `multiple`; `searchUrl` for server-side search; single-select `onCreate(query)` adds a `Create "<query>"` row (`data-test="combobox-create"`) when no label matches exactly — an action that selects nothing, the caller creates and then selects; the only picker — **no native `<select>`** |
| `hover-card` | the permission help cards |
| `sidebar` | the app sidebar (collapsible to icons; **resizable**, 12–24rem — see [The sidebar](#the-sidebar)) |
| `sonner` | toasts in daisyUI colours |
| `document-viewer` | the application's file viewer (owner, 2026-12-23): a large modal over `dialog` showing one file of a list — `files: {id, name, mime, viewUrl \| null, downloadUrl}[]`, `openId`, `onClose` — with Previous / Next and Download. An image is fitted and can be zoomed and rotated; a PDF is the browser's own reader in an `<iframe>` (no dependency) that carries **no `sandbox` attribute**, because Chrome will not start its PDF reader in a sandboxed frame — the file response's own CSP and `nosniff` are what stop it running anything; anything with a `null` `viewUrl` (a DOCX) shows "Preview not available" and a download button. General on purpose: the first user is Project Details → Tender documents ([`projects.md`](projects.md#tender-documents--built)) |

## 3. Shared — `components/shared/`

| Component | Use |
| --- | --- |
| `list-toolbar` | page size, clear filters, refresh, plus tabs as children |
| `column-filter-row` | the filter row under a table's headers — `text`, `select`, `stack`, `none` cells |
| `sortable-header` | a `<th>` that sorts when the column is in `sortable`; `nextSort(filters, column)` |
| `pagination` | windowed pager over a Laravel paginator |
| `bulk-action-bar` | with `hooks/use-row-selection` |
| `confirm-action-dialog` / `confirm-delete-dialog` | a confirmation that submits a Wayfinder form |
| `form-dialog-footer` | Cancel / Save & add another / Save & close; `saveLabel` renames the last for a save that says what it does ("Add 3 members") |
| `password-policy-checklist` | the live password rules (from the `passwordPolicy` shared prop) |
| `audit-history-dialog` (with `audit-diff-table`) | one record's whole audit history, `type` = morph alias; gate the trigger on `admin.audit-logs.view`. Promoted from `admin/` when the Project Details page became its second module's user |
| `sheet-import-dialog` | every spreadsheet import's upload → map → confirm dialog; one per list page, never copied ([`ARCHITECTURE.md` §9.13](../ARCHITECTURE.md#913-spreadsheet-imports)) |
| `pending-import-banner` | reopens or cancels the uploader's staged import |
| `import-result-panel` / `import-reject-list` | a partial import's rejected rows, with the download |
| `preview-banner` / `preview-widgets` | the 🧪 POC overviews' "Preview" banner and sample-data cards — throwaway with those pages ([`ARCHITECTURE.md` §5](../ARCHITECTURE.md#5-module-registry)) |
| `no-company-panel` | drawn by every company-scoped ERP list in place of its table when no company is selected ([`ARCHITECTURE.md` §9.10](../ARCHITECTURE.md#910-multi-company)); promoted from `hrm/` when Projects → Settings → Clients became its second module's user |

Module components that are not shared yet: the form dialogs —
`components/hrm/{department,designation,employee}-form-dialog.tsx` and
`components/projects/client-form-dialog.tsx` (the first with free-text `textarea` fields, which take
the whole row with `field-wide`). The employee dialog is the
reference for a dialog with a **conditional block** (the sign-in account and its temporary password)
whose state resets with `formKey`.

## 4. Hooks

| Hook | Use |
| --- | --- |
| `useCan(permission)` / `usePermissions()` | show or hide UI by permission (`['*']` = super admin). Convenience, not authorization |
| `useListFilters({ filters, url, only, refreshOnly })` | a list's filter/sort/page state, debounced visits, refresh on focus |
| `useFormDialog(close)` | `formKey`, `formProps`, `setIntent` for the three-button footer |
| `useAvailability(field, value, ignore?)` | live username/email check |
| `useOptionSearch(searchUrl, query)` | the combobox's server-side search (`?q=` → `{ data: ComboboxOption[] }`) |
| `useRowSelection(rows)` | ticked rows for `bulk-action-bar` |
| `usePasswordPolicy()` | the policy behind the live checklist |
| `useAppearance()` / `useThemeSetting()` | the active theme; persist a choice |
| `useFlashToast()` | renders `Inertia::flash('toast', …)` (mounted once in `app.tsx`) |
| `useNavGroups(groups)` | sidebar group and parent-row collapse state (call once, in `app-sidebar.tsx`); a parent row such as Projects → Settings is a `NavParent` ([`ARCHITECTURE.md` §8.3](../ARCHITECTURE.md#83-navigation)) |
| `useIsTruncated()` | `[ref, truncated]` — whether an element's text is clipped, re-measured on resize; the sidebar's sub-menu rows use it to show a tooltip only when there is something to reveal |
| `useInitials()` | avatar fallback text |
| `useUserNotifications(userId, cb)` (`lib/echo.ts`) | live push on the user's private channel |

## 5. Patterns

### 5.1 A list page

Reference: `pages/admin/users/index.tsx`.

```tsx
const { draft, visit, setFilter, clear, hasActiveFilter, refresh, refreshing } =
    useListFilters({ filters, url: index, only: ['things', 'filters'] });

<ListToolbar perPage={filters.per_page} perPageOptions={perPageOptions}
    onPerPage={(per_page) => visit({ per_page })} onClear={clear}
    hasActiveFilter={hasActiveFilter} onRefresh={refresh} refreshing={refreshing} />
<table className="table table-sm">
    <thead>
        <tr><SortableHeader column="name" sortable={sortable} filters={filters}
            onSort={(c) => visit(nextSort(filters, c))}>Name</SortableHeader> …</tr>
        <ColumnFilterRow filterable={filterable} draft={draft} onFilter={setFilter}
            cells={[{ type: 'text', column: 'name', label: 'name' }, …]} />
    </thead>
    …
</table>
<Pagination page={things} />
```

**The one exception** is a short catalogue read from code rather than a table —
`pages/admin/enums/index.tsx`: one card per item grouped by module, a search box and a module
`Combobox` filtered in the browser, no pagination ([`ARCHITECTURE.md` §8.6](../ARCHITECTURE.md#86-every-list-is-paginated-sortable-and-filtered-per-column)).
A database table always uses the list above.

### 5.2 A form dialog

Reference: `components/admin/user-form-dialog.tsx`.

```tsx
const [open, setOpen] = useState(false);
const close = useCallback(() => setOpen(false), []);
const { formKey, formProps, setIntent } = useFormDialog(close);

<Dialog open={open} onOpenChange={setOpen}>
    <DialogTrigger asChild>{children}</DialogTrigger>
    <DialogContent className="max-w-4xl">
        <DialogTitle>…</DialogTitle>
        <Form key={formKey} {...submit} {...formProps} options={{ preserveScroll: true }}>
            {({ processing, errors }) => (<>
                <div className="field-grid">… <InputError message={errors.name} /></div>
                <FormDialogFooter processing={processing} addAnother={isCreate}
                    onIntent={setIntent} saveTestId="save-thing" />
            </>)}
        </Form>
    </DialogContent>
</Dialog>
```

Fields are uncontrolled (`name` + `defaultValue`) unless the UI reacts to them; mark invalid fields
with `aria-invalid`. `submit` is a Wayfinder `Controller.action.form(id)`.

### 5.2.1 A details page

Reference: `pages/projects/management/projects/show.tsx` ([`ARCHITECTURE.md` §8.9](../ARCHITECTURE.md#89-a-details-page-shows-one-record-and-everything-done-to-it)).

- A link back to the list, then identity (code, state badges, name) with the actions beside it, then
  **tabs** (owner, 2026-12-24): Overview first, then one per child list. Overview is a summary (tiles and
  blocks with a *View …* link to the tab they summarise) over a two-column grid of `Card`s holding `<dl>`
  label/value pairs; an empty value reads "—". Each fact appears once.
- **The open tab is `?tab=` in the address** (daisyUI `tabs-box`, `role="tablist"`, `aria-selected`), read from
  `usePage().url` and switched with `router.replace({ url, preserveState, preserveScroll })` — client-side, so
  no request. No tab, or an unknown one, is Overview. A tab label may carry a count and a `badge-error` for
  what needs attention.
- Actions reuse the list's dialogs and routes. No second form for the same write.
- Breadcrumbs depend on the record, so the page calls `setLayoutProps({ breadcrumbs })`.
- **A moment in the reader's time zone** (`formatDateTime`) is filled in by the browser only — the
  server-rendering pass runs in another zone, and the two texts would raise a hydration error.
- A wall-clock value with no time zone uses `formatLocalDateTime`, never `Date`.

### 5.3 Feedback

The server answers every write with `back()` and `Inertia::flash('toast', ['type', 'message'])`:
`success`, `warning` (refused, you can fix the cause), `error` (refused by a rule), `info`. Do not
show your own success messages from the client.

### 5.4 The sidebar

The sidebar's right edge is a **drag handle** (`SidebarResizeHandle`, rendered last inside
`<Sidebar>` in `app-sidebar.tsx`). The rules:

- **Drag** sets the width between **12rem and 24rem**; 16rem is the default. While the pointer is
  down the width is written straight onto the wrapper's `--sidebar-width`, so a drag re-renders
  nothing; it is committed to state, and saved, on release.
- **Drag past the minimum** (below 10rem) snaps to the 3rem icon rail and **persists** that collapse
  through the same `sidebar_state` cookie the header toggle writes. The saved width is kept for when
  it is expanded again.
- **Double-click** the handle, or press **Home**, restores 16rem; **←/→** nudge it by 16px. The
  handle is focusable and announces itself as a separator with its value and bounds.
- The chosen width is saved **per user** — `PATCH settings/sidebar-width`
  ([`settings.md` §5](settings.md#5-sidebar-width--the-drag-handle)) — and reaches the shell as the
  `sidebarWidth` shared prop. `AppShell` owns that one request; nothing else writes it.
- The handle is **desktop only** and hidden while the sidebar is collapsed.

**A clipped nav label owes a tooltip.** A sub-menu row's label truncates, so `NavChildItem` measures
it with `useIsTruncated()` and wraps the row in daisyUI's `tooltip`/`data-tip` **only when the text
actually overflows** — short labels stay quiet. Top-level rows keep their existing behaviour: a
tooltip in the icon rail only, where the label is hidden outright.

## 6. Theming

All 35 daisyUI themes plus **System**. The theme is set on `<html data-theme>` by the root template
before first paint and kept in step by `ThemeSync`; components must not read the theme to choose
colours — use daisyUI classes and it follows automatically.

## 6.1 Training and Bangla text

`components/training/` is the in-app manual: the vocabulary every guide is written in, the guide
loader, the EN / বাংলা toggle, the table of contents and the header's **?** (`TrainingHelpButton`,
beside the bell in `app-sidebar-header.tsx`). A guide uses the vocabulary and nothing else —
[`training.md`](training.md) §4. Bangla renders in the self-hosted **Nikosh** font, limited by
`unicode-range` to the Bengali block, so English stays Instrument Sans (`resources/css/app.css`).

## 7. Conventions

- Imports alphabetised, type imports separate (`import type`); `curly` braces always (ESLint).
- 4-space indentation, single quotes, 80 columns (Prettier + the Tailwind class sorter).
- Pages: `pages/{module}/{resource}/index.tsx`; module components in `components/{module}/`; promote
  to `shared/` when a second module needs it.
- Never edit `resources/js/actions|routes|wayfinder` or `lib/enums.ts` — they are generated.
- A changed screen means a changed guide: read its guide in `components/training/guides/` against
  the new behaviour, and recapture its screenshots ([`training.md`](training.md) §6).

## Two rules learnt from the screens (2026-12-26)

- **A form dialog never passes `preserveState: false`.** Discarding the page's state remounts it under
  the open dialog: "Save & add another" closes, and the dialog reports itself as a vanished row.
- **The app header must fit a phone.** The breadcrumbs shrink (`min-w-0`) and show only the current
  page below `sm`; the company switcher shows the short code; the controls on the right never move off
  screen.
