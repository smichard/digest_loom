# Tasks

## 1. The cleanup record

- [x] 1.1 Add the `sign_in_cleanups` table (unique `auth_subject`, `provider_user_id`, nullable `name` and `email`, `last_signed_in_at`, `deleted_by`, `created_at`) and a `SignInCleanup` model with `BY_USER` and `BY_ADMIN` constants, a factory-style `forUser()` that derives the provider user ID with `Str::afterLast`, and a scope for entries whose identity has no account; verify migrations run on SQLite and PostgreSQL and a unit test pins the derivation for an issuer with a port and a numeric subject, and the unique constraint.
- [x] 1.2 Record the entry in `AccountDeleter::delete()` before `$user->delete()`, behind a `$deletedBy` parameter that defaults to the user, pass `BY_ADMIN` from `AdminController::destroy()`, and record nothing for local or legacy email accounts; verify feature tests for self-deletion, administrator deletion, local deletion and a refused cancellation leave exactly the expected rows.
- [x] 1.3 Delete a pending entry in `OidcController::callback()` once the allowlist has admitted the login; verify an OIDC test signs in again after a deletion, gets a new empty account and leaves no entry, while a refused login leaves the entry in place.

## 2. The console tab

- [x] 2.1 Add `GET /admin/sign-ins` inside the admin group, gated on `OidcClient::isConfigured()`, an `oidc` prop from `AdminController::render()`, the menu item in `Admin.vue`, and a `SignIns` part showing the count, the table and the three limit statements; verify feature tests for the configured case (oldest first, count) and the unconfigured case (no tab, 404) plus a JS test of the tab's helpers in `admin.js`.
- [x] 2.2 Add `GET /admin/sign-ins/export` returning the CSV with quoted cells, formula-leading values neutralised and `Cache-Control: no-store`; verify a feature test checks the headers, the header row, the row order and that an email or name starting with `=` comes out prefixed with an apostrophe.
- [x] 2.3 Add `DELETE /admin/sign-ins` and `DELETE /admin/sign-ins/{cleanup}`, both filtered by the no-live-account guard, deleting the rows and writing one `sign_in_removed` audit entry with `count` and `provider_user_ids`; verify tests mark one entry, mark all (an entry for a live identity stays), and assert the audit entry has no target account, name or email.
- [x] 2.4 Wire the per-row and bulk actions in the tab with `requestJson`, reloading from the returned remaining count; verify a JS test of the action state and a browser check that marking a row removes it without a page reload.

## 3. Documentation

- [x] 3.1 Update README: Settings → Account (what the cleanup entry keeps and until when), Admin console (the `Sign-ins` tab, the CSV and the mark-after-deleting-at-the-provider order), the audit log's action list with `sign_in_removed`, and a "Zitadel seats" note (never-signed-in users, one provider user may serve other apps, the provider's delete marks the user `deleted` so the seat count must be checked in billing, no automation, review the tab regularly); verify the texts match the tab and the spec scenarios.
- [x] 3.2 Add one line to the README's Upgrading notes: the tab appears once OIDC is configured and only records deletions made after the update, so older deletions can only be found by diffing a backup by hand; verify it reads correctly next to the existing upgrade notes.

## 4. Integration

- [x] 4.1 Run `php artisan test` and the JS suite; verify no new failures beyond the two known local-only ones (CheckoutTest pay URL and MailConfiguredTest).
- [x] 4.2 Check the flow against the local OIDC instance: sign in through the test realm, delete the account, open the `Sign-ins` tab, download the CSV and mark the entry; verify the row disappears, the audit log shows only the provider user ID, and no request reaches the identity provider.

## Workflow follow-up

- Review the change with the project's usual gates, then archive it after implementation is verified.