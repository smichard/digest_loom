# Proposal

## Why

Deleting an account destroys the only record of which identity provider user it belonged to: `users.auth_subject` holds `issuer|sub`, where `sub` is the Zitadel user ID (`OidcController::callback`). The operator pays Zitadel per seat, and a Zitadel user outlives the app account, so after a self-deletion or an admin deletion the seat stays paid for and nothing in the installation says which identity to remove. Zitadel's own console cannot close the gap either: its user list filters by email and username, not by user ID, and it keeps no per-user last sign-in on the user record. The application is the only place that knows "this person no longer has an account here", and it forgets that at the moment it deletes.

## What Changes

- Deleting an OIDC account records one cleanup entry for its identity: the provider user ID, the name and email as they were, the last sign-in and the deletion time, plus whether the user or an administrator deleted it. It is the only thing kept after the account's data is gone.
- A successful OIDC sign-in removes the entry for that identity, so someone who returns before the operator cleans up is never on the list. The list also never shows an identity that still has an account.
- The admin console gets a `Sign-ins` tab, shown only while OIDC is configured, listing the entries oldest first with the count. It offers a CSV download (name, email, provider user ID, last sign-in, deleted at) and a "mark removed at the provider" action for one entry or all listed. Marking deletes the entry — it is a work item, not an archive — and writes an audit entry containing only the provider user ID, without the name or email.
- No automation and no identity provider API: the operator deletes the users in Zitadel as before, then ticks them off. The tab and README state what the app cannot see: identities that never signed in here, that a provider user may serve other apps, and that Zitadel marks a deleted user as `deleted` rather than removing the record, so the seat count must be checked in billing.
- No **BREAKING** change: existing accounts, deletion behaviour and billing are untouched, and the new record only exists for accounts deleted after the update.

## Capabilities

### New Capabilities

- `idp-sign-in-cleanup`: what the application records when an OIDC account is deleted, who may see the cleanup list and what it guarantees, the CSV and marking actions, and the explicit limits of its coverage.

### Modified Capabilities

- `account-deletion`: deleting an OIDC account records the cleanup entry with the identity and keeps it until the operator confirms the provider removal, alongside the existing promise that everything else is deleted.
- `admin-console`: the console gains the `Sign-ins` tab, shown only with OIDC configured, and the audit log gains the `sign_in_removed` action with no target account.

## Impact

- `app/Auth/AccountDeleter.php`: records the entry inside the deletion transaction, for both the user's and the administrator's deletion.
- `app/Http/Controllers/OidcController.php`: removes the entry on a successful sign-in.
- `app/Http/Controllers/AdminController.php`: the tab's data, the CSV and the marking endpoint; `app/Http/Middleware/EnsureAdmin.php` already guards them.
- New model and migration for the cleanup entries; `routes/web.php`; `resources/js/Pages/Admin.vue` and a new part for the tab.
- `openspec/specs/account-deletion` and `openspec/specs/admin-console` deltas, and README sections on account deletion and on Zitadel seats.
- Tests: `tests/Feature/Admin/AdminActionsTest.php` or a new `SignInCleanupTest`, `tests/Feature/Billing/AccountBillingTest.php` for the deletion hook, and the OIDC sign-in test.