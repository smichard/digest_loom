# Proposal

## Why

Once strangers can sign up, the operator needs to act without opening the database:
- block an abusive account
- help a user who is stuck
- give a partner or tester the paid plan
- raise one user's limit
- remove an account on request

Every such action on someone else's account must be traceable, both for the operator's own accountability and for privacy requests.

## What Changes

- **Administrators:** admins are the accounts whose verified email is in `ADMIN_EMAILS`, OIDC users in a group from `OIDC_ADMIN_GROUPS`, and the local account from the environment. The local account counts because it is by definition the operator of a self-hosted installation. Admin status is re-evaluated on every request, so removing an address from `ADMIN_EMAILS` takes effect immediately.
- **Admin console:** a new page at `/admin`, linked from the settings page for admins only.
  - It lists accounts with search and paging: name, email and whether it is verified, sign-in method, plan, created, last sign-in, number of feeds and stars, and status.
  - It does not show users' feeds, stars, share texts or settings.
- **Admin actions** on an account other than their own:
  - suspend (with a reason) and unsuspend
  - grant a complimentary Pro or Premium plan, or remove it, when billing is active
  - override that account's feed, star, share list and daily AI limits
  - delete the account, with the same effects as self-deletion, including cancelling its subscription
- **Suspension:** a suspended account can't sign in by any method, and its open sessions and remember cookies end. Its `/favorites` feed and digest stop. Its data is kept until it is unsuspended or deleted.
- **Backups page:** when backups are configured, a `Backups` tab shows the recent backup, verification and restore runs and the stored backups. Its `Back up now` button starts a backup within about a minute. Restoring stays on the command line, because it replaces the whole installation and needs a container restart.
- **Audit log:** every admin action is recorded with the admin, the target account, what changed and when, and can be viewed in the console. Entries outlive the deletion of the target account.

## Capabilities

### New Capabilities
- `admin-console`: who is an administrator, the account list, the admin actions, and the audit log.
- `account-suspension`: what a suspended account can and cannot do, and how suspension is lifted.

### Modified Capabilities
- None. Limit overrides and complimentary plans are defined in `admin-console` as taking precedence over the plan limits. The quota and billing requirements themselves stay as written in `resource-limits` and `billing`.

## Impact

- **Depends on:**
  - `add-email-account-foundation`, for verified emails and account deletion.
  - `add-paddle-billing`, for `Entitlements`, which overrides and complimentary plans extend. Without billing, the plan column and the complimentary plan action are hidden.
- **Code:**
  - Columns on `users`: `suspended_at`, `suspension_reason`, `comp_plan` (`pro` or `premium`), `oidc_admin`, and limit overrides.
  - An `admin_audit_log` table, an `Admin` gate and middleware, and a suspension check in every sign-in path plus a middleware for existing sessions.
  - `AdminController` and an `Admin.vue` page.
  - The backup endpoints and a scheduler entry that starts a requested backup, using `add-offsite-backups` (already implemented).
- **Configuration:** `ADMIN_EMAILS` and `OIDC_ADMIN_GROUPS`.
- **Privacy:** the console deliberately shows only account metadata and counts.
