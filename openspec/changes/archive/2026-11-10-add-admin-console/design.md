# Design

## Context

- **Accounts:** `users` has `auth_provider`, `auth_subject`, `email`, `email_verified_at` (from `add-email-account-foundation`), `last_login_at` and `feed_token`.
- **Sign-in paths:**
  - `LoginController::login` (local)
  - `OidcController::callback`
  - the email-link confirmation from the foundation
- **Existing sessions** pass through `auth`, `auth.session` and `LimitRememberedSessions` (generalized in the foundation).
- **From `add-paddle-billing`:**
  - `Entitlements::for(User)` decides plan, limits and features, and `Quota::limitFor()` reads limits from it.
  - `Billing::beforeAccountDeletion()` cancels subscriptions.
- **Account deletion** is one action from the foundation (`DELETE /settings/account`) that collects, deletes, notifies and logs out.
- **OIDC groups:** they are only available during the OIDC callback, so they are not stored today.

## Goals / Non-Goals

**Goals:**
- One place decides "is admin" and one place decides "is suspended", and every entry point uses them.
- Admin actions reuse the user-facing deletion and the billing entitlement code, rather than duplicating them.
- An append-only audit trail independent of the accounts it describes.

**Non-Goals:**
- Impersonating users, or viewing their content.
- Roles beyond "admin", and admin management in the UI. Admins come from configuration.
- Bulk actions, CSV export of users, statistics dashboards.
- Editing a user's subscription. That happens in Paddle's dashboard, and webhooks update the account.

## Decisions

### 1. Admin gate
`Gate::define('admin', fn (User $u) => …)` implements the three rules:
- `ADMIN_EMAILS`, parsed once per process like the other allowlists, matched against `email` only when `email_verified_at` is set
- `users.oidc_admin`
- `auth_provider === local`

`users.oidc_admin` (boolean) is set on every OIDC callback from the groups claim against `OIDC_ADMIN_GROUPS`, because groups are only known at that moment. Losing the group takes effect at the next OIDC sign-in, which the `OIDC_SESSION_DAYS` limit already bounds.

An `EnsureAdmin` middleware on the `/admin` route group aborts with 404 for non-admins (`abort(404)`, not 403), so the console's existence isn't revealed.
- *Alternative: store an `is_admin` column for everyone.* Rejected. Configuration-driven admins would need a sync step, and removing someone from `ADMIN_EMAILS` would not take effect immediately.

### 2. Suspension
Columns: `users.suspended_at` (nullable) and `suspension_reason`. Suspension is checked in two places:
- **Sign-in:** a `User::isSuspended()` check in each sign-in path, right before `Auth::login`. Each path renders the "This account is suspended." refusal through its existing error mechanism: validation error, `login_error` flash, or the confirmation page state. The email-link request path checks suspension as part of admission, so its response stays identical.
- **Existing sessions:** a `RejectSuspended` middleware in the authenticated group, after `auth.session`. It logs out, invalidates the session and redirects to `/login` with the message, or returns 401 for JSON.

Further effects:
- `StarredFeedController` treats a suspended owner like a missing token (404).
- The digest eligibility query excludes `suspended_at IS NOT NULL`.
- The foundation's mail base refuses non-deletion mail to suspended users.

### 3. Overrides and complimentary plan
Columns: `users.comp_plan` (nullable string: `pro` or `premium`, the plan keys of `add-paddle-billing`) and nullable integer overrides `limit_feeds`, `limit_starred`, `limit_shared`, `limit_ai_per_day`.
- `Entitlements::subscribedPlan()` returns the higher of the entitling subscription's plan and `comp_plan`, using `Entitlements::plan($name)` to build it. `add-paddle-billing` resolves the plan from the subscription's price and memoises the plan key per user, so the override hooks in there.
- After resolving plan limits, a non-null override replaces the corresponding limit (`0` = unlimited).
- When billing is inactive, the complimentary plan has no effect and is hidden. Overrides still apply on top of `LIMIT_*`.

Columns on `users` rather than a separate table: a fixed, small set of optional fields per account, read on every quota check.

### 4. Admin deletion reuses the account deletion action
The foundation's deletion steps move into an `AccountDeleter::delete(User $target)` service, which the user-facing controller and `AdminController` both call. That covers the billing hook, the cascades, thumbnail cleanup and the notice. Only the user-facing controller logs the current session out. The admin flow requires typing the target's name, like self-deletion.

### 5. Audit log
The `admin_audit_log` table has:
- `id`, `created_at`
- `admin_user_id` (nullable, no FK cascade), `admin_name`, `admin_email`
- `target_user_id` (nullable, no FK), `target_name`, `target_email`
- `action` (`suspended`, `unsuspended`, `comp_granted`, `comp_removed`, `limit_set`, `limit_cleared`, `deleted`, `backup_requested`)
- `details` (JSON: reason, or `{field, old, new}`), `ip`

Names and emails are copied in, so entries stay meaningful after deletions. Writes happen in the same transaction as the action. The model has no update or delete paths, and no route modifies the table. Retention is left to the operator (README notes the personal data it contains).

### 6. Console UI
An Inertia `Admin.vue` page with two tabs, Accounts and Audit log, server-paginated at 50 entries.
- The account list query selects only metadata columns plus `withCount(['feeds', 'starredPosts'])`. The privacy rule is enforced by what the controller sends, not only by the UI.
- Actions are JSON endpoints under `/admin/users/{user}/…` in the `throttle:write` group, guarded by `EnsureAdmin`, refusing `$target->is($admin)` for suspend and delete.
- Confirmation is inline, with no browser `confirm()`.

### 7. Backups page
The `Backups` tab exists only when `Backups::configured()` (from `add-offsite-backups`). Its endpoints sit behind `EnsureAdmin` and return 404 otherwise.
- `GET /admin/backups` returns the newest 50 `backup_runs` (`latest('started_at')`) and whether a backup is requested or running.
- `GET /admin/backups/stored` returns `BackupReader::list()`, with storage errors caught and returned as a message. It is a separate request made when the tab opens, so an S3 call doesn't slow every visit to the console.
- `POST /admin/backups` (`throttle:write`) refuses while a backup is requested, a `backup_runs` row is `running` or the `BackupCreator::LOCK` is held. Otherwise it sets the cache flag `backup:requested` and writes the `backup_requested` audit entry in one transaction. The audit entry has no target, so `target_user_id`, `target_name` and `target_email` are null for it.
- `routes/console.php` schedules `rss:backup` every minute `->when(fn () => Cache::pull('backup:requested'))`, `->withoutOverlapping()` and `->runInBackground()`, only when backups are configured.
- *Alternative: a queued job.* Rejected. The database queue releases a job again after `retry_after` (90 s), and the worker stops it after its timeout, while a backup can take far longer. That would produce duplicate or killed runs. The scheduler runs commands from cron without these limits, and the backup lock still stops overlap with a running backup or restore.

The tab polls `GET /admin/backups` while a backup is requested or running. It shows the restore command and links README's restore drill instead of a restore action.

## Implementation notes and deviations

Recorded while implementing; each names the task group it belongs to.

- **Group 1:** `ADMIN_EMAILS` is `rss_auth.admin_emails` and `OIDC_ADMIN_GROUPS` is `rss_auth.oidc.admin_groups`. An `App\Auth\Admins` singleton parses `ADMIN_EMAILS` once per process (like `AddressPolicy`), so a changed list takes effect on restart; the `admin` gate asks it on every request. `users.oidc_admin` only counts for OIDC accounts, and it is written on every admitted OIDC callback from the same groups claim (`OIDC_GROUPS_CLAIM`) the allowlist reads. The console's routes didn't exist yet in group 1, so `EnsureAdmin` was verified on a probe route registered by the test; the real `/admin` routes get their 404 tests in groups 4 and 5. The settings page gets an `admin` prop, and the `Admin` link is the last entry of the left pane.
- **Group 2:** `User::SUSPENDED_MESSAGE` holds the refusal text. The OIDC callback checks suspension before it updates the account, so a suspended account's name, email and `oidc_admin` stay as they were. The email-link confirmation page already shows the refusal when it opens (not only when the button is pressed), for a link sent before the suspension. The mail refusal sits in `AccountMail::send()`, so it applies when a queued mail actually goes out; because addresses aren't unique across sign-in methods, a mail is refused only when every account with the recipient address is suspended. `AccountDeleted` opts out of the refusal. `SendDigestJob` re-checks suspension when it runs, like the other eligibility conditions.
- **Group 3:** `Entitlements` still memoises only the subscription's plan; the complimentary plan and the overrides are read from the user model in `resolve()` on every call, so a change by an admin needs no `forget()`. A complimentary plan counts only when it ranks above the subscription's plan (free < pro < premium); with a subscription to the same plan the account is simply a subscriber. `Plan` got a `complimentary` flag: its label reads "Premium (complimentary)", and `isPaid()` is false for it because no subscription pays for it. So the Plan menu shows no subscription dates for it, and checkout is still possible from a complimentary plan (an upgrade from a complimentary Pro to a bought Premium). The checkout additionally refuses when an entitling subscription exists, for a Pro subscriber whose plan a complimentary Premium covers, so no second subscription is bought. The override columns are unsigned integers.
- **Group 4:** `App\Auth\AccountDeleter::delete($user, $alongside)` holds the deletion steps (billing cancellation, cascades, thumbnail cleanup, notice) and throws `BillingException` when Paddle refuses; each controller turns that into its own validation error. `$alongside` runs inside the deletion's transaction, which is how the `deleted` audit entry is written atomically with the deletion. The endpoints are `POST /admin/users/{user}/suspend` (`reason`, up to 500 characters) and `/unsuspend`, `PUT`/`DELETE /admin/users/{user}/comp` (`plan`; 404 without billing), `PUT`/`DELETE /admin/users/{user}/limits/{feeds|starred|shared|ai_generations_per_day}` (`value`, 0 to 1,000,000) and `DELETE /admin/users/{user}` (`confirm`). Every action, not only suspend and delete, is refused on the admin's own account, as the spec's "on an account other than their own" says; suspend and delete use the spec's message, the others "You can't change your own account here.". No-op actions (suspending a suspended account, unsuspending an active one, removing a missing complimentary plan, clearing a missing override) are refused so the log only holds real changes. Details are `{reason}` for suspend and unsuspend (the reason that was lifted), `{field, old, new}` for the plan and limits, and nothing for deletion. Each action answers with the account's console row, so the UI updates without a reload.
- **Group 5:** The tabs are separate URLs of one `Admin` page: `/admin` (Accounts, `?q=` and `?page=`) and `/admin/audit` (Audit log, `?page=`), each server-paginated at 50 and sent as `{data, page, last_page, total}`. Accounts are ordered by `created_at` then ID, newest first; the search is a plain `LIKE` on name and email (no escaping of `%`/`_`, harmless for an admin search). With billing the plan column is `Entitlements::for()->label()`, one subscription lookup per listed account (at most 50). The entry panel opens below the table from the account's name and works on the row data already loaded; actions replace the row with the endpoint's answer. Inline confirmation is a small `InlineConfirm` part (Confirm/Cancel next to the action); deletion is confirmed by the typed name alone, like self-deletion. Text helpers and the action request live in `resources/js/admin.js`, which `tests/js/admin.test.js` covers, since the JS tests cover modules rather than components. On one's own row the panel shows a note instead of the actions. The browser check ran every action against a scratch installation with billing configured (fake Paddle settings, no Paddle calls needed).
- **Group 6:** `GET /admin/backups` is the Backups tab of the `Admin` page, with a `backupState` prop (`{runs, requested, running}`); the tab polls it with Inertia partial reloads (`only: ['backupState']`) instead of a separate JSON endpoint. `GET /admin/backups/stored` answers `{backups, error}`, the error prefixed "The backup storage can't be read:". `POST /admin/backups` answers 422 "A backup is already requested or running." when the flag is set, a `backup_runs` row of any kind is `running`, or `BackupCreator::LOCK` can't be taken (taken and released at once to test it). The flag is stored with `Cache::forever`, written after the audit entry inside the transaction, so a failed audit write sets no flag. The scheduler entry sits in its own `if (Backups::configured())` block next to the daily backup's `Backups::requested()` block; `schedule:list` is checked by running artisan in a subprocess with and without the backup variables. The restore section names `docker exec -u www <container> php85 artisan rss:backup:restore latest` and links README's restore drill on GitHub. The browser check ran a real backup against the S3 service through `Back up now` and `schedule:run`, using a separate small storage directory: with the checkout's own 45 MB of stored images the upload fails with "Cannot seek a PumpStream", a pre-existing defect of the offsite backups (a non-seekable stream above the S3 SDK's 16 MB multipart threshold), not of this change. It is reported for a follow-up and not fixed here.
- **Group 7:** README gets an "Admin Console" section (administrators, accounts and actions, suspension effects, audit log with its personal data and retention left to the operator, the Backups page), `OIDC_ADMIN_GROUPS` in the OIDC example, the `Admin` entry in the Settings menu list and a pointer from "Offsite Backups". `.env.example` lists none of the sign-in variables, so it stays unchanged. Gates: `php artisan test` (836 passed, 20 S3 tests skipped without `BACKUP_TEST_S3_ENDPOINT`; the backup tests also pass against the S3 service), PHPStan, `npm test` (176), `npm run build`, PHP CS Fixer, `openspec validate add-admin-console --strict`; `openspec validate --specs --strict` still fails only on the existing feed-favicons spec.

## Risks / Trade-offs

- **[Risk]** A compromised admin session can delete accounts. → Deletion needs the typed name, every action is audited with the IP, and admin status for OIDC is bounded by session days. Re-authentication for destructive admin actions can be added with the later security work.
- **[Risk]** The local account is always an admin, which may surprise SaaS operators who also keep `AUTH_USERNAME`. → README states it. SaaS installations are expected to run without a local account or with a strong one.
- **[Trade-off]** OIDC admin rights are revoked only at the next OIDC sign-in. → Bounded by `OIDC_SESSION_DAYS`. For immediate removal the operator suspends the account.
- **[Risk]** Without cron, `Back up now` never starts. → The image always runs cron, and the tab shows "requested" until the run appears.
- **[Risk]** The audit log grows without bound. → Rows are small. A retention command can come later, without spec changes to the actions.

## Migration Plan

1. Migrations: the new `users` columns (all nullable or defaulting to false) and `admin_audit_log`.
2. Deploy: no behaviour change for users. The local account and `ADMIN_EMAILS` admins see the Admin link.
3. Rollback: roll back the migrations. Suspended users become active again, which the operator must be aware of.
