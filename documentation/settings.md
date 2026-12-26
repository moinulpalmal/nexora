# Settings Module — Reference

> **Scope.** The signed-in user's **own account**: profile, password, theme and the selected company. Application-wide
> configuration is not here — it is Admin → Application Settings
> ([`admin.md` §5](admin.md#5-application-settings)). Where things live:
> [`ARCHITECTURE.md`](../ARCHITECTURE.md).

Routes: `routes/settings.php`, URL `settings/*`, behind `auth` only — everyone may manage their own
account, so there is no permission. Pages render inside `SettingsLayout`
([`ARCHITECTURE.md` §8.1](../ARCHITECTURE.md#81-layout-resolution--resourcesjsapptsx)).

## 1. Profile — `settings/profile`

| Field | Notes |
| --- | --- |
| Photo | upload (jpg/png/webp ≤ 2 MB) or remove; stored through `Services\Admin\AvatarStorage` by `Commands\Settings\UpdateProfileCommand`, same as the admin screen |
| Name, phone | change freely |
| Username, email | **changing either asks for your current password** — they are what you sign in with, so an unattended session cannot be used to take the account over |
| Employee code | shown, not editable — administrators manage it, and your roles |

The current-password box appears only once the username or email actually differs from the stored
value (`ProfileUpdateRequest::changesSignInIdentity()` is the server's rule). Changing case only
(`JDoe` → `jdoe`) is not a change. Every change is audited with you as the actor.

**There is no "delete my account".** Accounts are retired by administrators (soft delete, restorable).

## 2. Security — `settings/security`

Change your password: current password + new password (+ confirmation), throttled to 6 attempts a
minute, and the page itself asks you to confirm your password if you have not recently
(`RequirePassword`). The new password follows the password policy, with the live checklist, and
**must differ from the current one** — so a temporary password cannot be "changed" to itself. You stay
signed in after changing it: the settings routes carry `auth.session`, which stores the new hash.
There is no two-factor authentication (owner, 2026-10-26).

**A temporary password must be replaced** (owner, 2026-10-29; [`ARCHITECTURE.md`
§9.2](../ARCHITECTURE.md#92-authentication--password-policy)). While `users.must_change_password` is
set — a new account from Admin → Users or HRM → Employees, or a password an administrator reset —
`EnsurePasswordIsChanged` sends every request here. The page skips the password-confirmation step
for that visit and shows a **"Choose your own password"** alert above the form; saving clears the
flag and the rest of the application opens. Sign-out, the bell and the help dialog stay reachable
meanwhile.

## 3. Appearance — `settings/appearance`

Pick any of daisyUI's 35 themes or **System** (follows the operating system's light/dark). The choice
is saved to your account (`users.theme`) and follows you to every device; the sign-in page on a
machine you have used shows your theme too (a cookie mirrors it).

## 4. Company — the header switcher

The company the user works in is chosen from the switcher in the app header (`PUT settings/company`,
`company-selection.update`), not from a settings page; it is remembered on the account. What it
offers and how the choice is checked is Admin's to describe
([`admin.md` §10](admin.md#10-companies)).

## 5. Sidebar width — the drag handle

The sidebar is **resizable**: its right edge is a drag handle, and the width the user leaves it at is
theirs, kept on their own row (`users.sidebar_width`, in pixels) so it follows them between devices —
the same decision as the theme, and unlike the open/closed state, which stays a cookie (owner,
2026-12-14).

| | |
| --- | --- |
| Route | `PATCH settings/sidebar-width`, `sidebar-width.update` — `auth` only, no permission: it is the user's own preference |
| Request | `Settings\SidebarWidthUpdateRequest` — `sidebar_width` required, integer, **192–384** (12rem–24rem) |
| Command | `Commands\Settings\UpdateSidebarWidthCommand` — writes through `UserRepository::updateDetails()`, no guard, no transaction |
| Response | `back()` with **no toast** — a drag needs no confirming, and the result is on screen |
| Audit | **Audited**, like the theme: the change lands as an `updated` row on the user |
| Shared prop | `sidebarWidth` (pixels, or `null` for the 16rem default), read once when the sidebar mounts |

There is **no control on the Appearance page**: the handle, its double-click reset and its arrow keys
are the whole interface. How it behaves is a UI standard, in
[`frontend.md`](frontend.md#the-sidebar). It is desktop only — the mobile sheet keeps its 18rem.

## 6. Training guides

Profile, Security and Appearance each have a guide under
`resources/js/components/training/guides/settings/`. Change a guide in the same change as its screen
([`training.md` §5](training.md#5-the-gate--traininggaps)).

## 6. Testing

`tests/Feature/Settings/`: `ProfileUpdateTest`, `SecurityTest`, `AppearanceTest`,
`ForcedPasswordChangeTest`, `CompanySelectionTest`; `tests/Feature/PasswordPolicyTest.php`.
