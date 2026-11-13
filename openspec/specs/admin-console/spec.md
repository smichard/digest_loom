# admin-console Specification

## Purpose
Gives the operator's administrators a page to see the accounts of the installation and to suspend, adjust, comp or delete them, with every action recorded in an audit log.

## Requirements

### Requirement: Who is an administrator
An account SHALL be an administrator when any of these is true:
- its verified email is listed in the comma-separated `ADMIN_EMAILS`, compared case-insensitively
- it is an OIDC account whose last OIDC sign-in reported a group listed in `OIDC_ADMIN_GROUPS`
- it is the local account from the environment

This SHALL be evaluated on every request.

#### Scenario: Admin by email
- **WHEN** `ADMIN_EMAILS=ops@example.com` and an email account with verified `ops@example.com` opens `/admin`
- **THEN** the admin console is shown

#### Scenario: Unverified email
- **WHEN** a local or email account has `ops@example.com` as an unverified email
- **THEN** it is not an administrator because of `ADMIN_EMAILS`

#### Scenario: Removed from the list
- **WHEN** an admin's address is removed from `ADMIN_EMAILS` and the container restarted
- **THEN** their next request to `/admin` gets 404

### Requirement: The admin console is only for administrators
`/admin` and every admin endpoint SHALL respond with 404 to signed-in users who are not administrators, and SHALL require a session like every page. The settings page SHALL link to the console only for administrators.

#### Scenario: Regular user
- **WHEN** a non-admin user requests `/admin` or sends an admin action
- **THEN** the response is 404 and nothing changes

#### Scenario: Link
- **WHEN** an admin opens the settings page
- **THEN** the left pane shows an `Admin` link, which non-admins don't see

### Requirement: Account list
The console SHALL list accounts, 50 per page, newest first, searchable by name or email. Each entry SHALL show:
- name, email and whether it is verified, sign-in method
- plan (when billing is active)
- created and last sign-in dates
- number of feeds and stars
- status: active, suspended or admin

It SHALL NOT show the content of a user's feeds, stars, share list or settings.

#### Scenario: Search
- **WHEN** an admin searches for `example.org`
- **THEN** only accounts whose name or email contains `example.org` are listed

#### Scenario: No content
- **WHEN** an admin opens an account's entry
- **THEN** they see its counts but not the feed names, starred titles or share texts

### Requirement: Admin actions
On an account other than their own, an administrator SHALL be able to:
- suspend it with a reason, and unsuspend it
- grant a complimentary Pro or Premium plan, or remove it, when billing is active
- set or clear overrides for its feed, star, share list and daily AI generation limits
- delete it, after typing the account's name

Admins SHALL NOT be able to suspend or delete their own account from the console.

#### Scenario: Override a limit
- **WHEN** an admin sets a feed limit override of 1000 for a Pro user with a plan limit of 300
- **THEN** that user can save up to 1000 feeds, and other users still have 300

#### Scenario: Clear an override
- **WHEN** an admin clears the override
- **THEN** the user's limit is the plan's again, and nothing they saved is removed

#### Scenario: Complimentary plan
- **WHEN** billing is active and an admin grants a free user the complimentary Premium plan
- **THEN** the user has Premium's limits and features without a subscription, and the Plan menu shows "Premium (complimentary)"

#### Scenario: Delete
- **WHEN** an admin types the account name of a subscribed user and deletes the account
- **THEN** the subscription is cancelled, the account and its data are deleted as on self-deletion, and the user is notified if their email is verified

#### Scenario: Not on yourself
- **WHEN** an admin tries to suspend their own account through the admin endpoint
- **THEN** it is refused with "You can't suspend or delete your own account here."

### Requirement: Limit overrides take precedence over the plan
A limit override set by an administrator SHALL replace that one limit of the user's plan, with `0` meaning unlimited as for the configured limits. A complimentary plan SHALL entitle its plan, Pro or Premium, regardless of subscription state. A subscription to a higher plan SHALL win over a lower complimentary one.

#### Scenario: Override on the free plan
- **WHEN** billing is active and an admin sets a star limit override of 2000 for a free user
- **THEN** the user can star up to 2000 posts while keeping the free plan's other limits

### Requirement: Audit log
Every admin action SHALL be recorded with the time, the administrator's name and email, the target account's ID, name and email at that time, the action, the reason or the old and new values, and the admin's IP. The console SHALL show the log newest first. Entries SHALL be kept when the target or the admin account is deleted, and SHALL NOT be editable or deletable through the application.

#### Scenario: Recorded suspension
- **WHEN** admin `ops@example.com` suspends `spam@example.net` with reason "Bulk sign-ups"
- **THEN** the audit log shows that entry with the time, both addresses, "suspended" and the reason

#### Scenario: After deletion
- **WHEN** an admin deletes an account
- **THEN** the log keeps the deletion entry with the deleted account's name and email

### Requirement: Backups page when backups are configured
When backups are configured, the console SHALL have a `Backups` tab with the newest 50 backup, verification and restore runs (kind, status, start, duration, size, backup name, error) and the stored backups (name, size, creation time), newest first. When the storage can't be reached, the tab SHALL show the storage error instead of the stored backups and still list the runs. It SHALL NOT show the passphrase or the storage credentials.

#### Scenario: Configured
- **WHEN** backups are configured and an admin opens the `Backups` tab
- **THEN** the recent runs and the stored backups are listed, newest first

#### Scenario: Not configured
- **WHEN** backups are not configured
- **THEN** the console has no `Backups` tab and the backup endpoints return 404

#### Scenario: Storage unreachable
- **WHEN** the storage rejects the credentials or can't be reached
- **THEN** the tab shows the storage error in place of the stored backups, and the recent runs are still listed

### Requirement: Back up now
The `Backups` tab SHALL have a `Back up now` button that requests a backup, which starts within about a minute. While a backup is requested or running, the button SHALL be disabled and further requests SHALL be refused. Each request SHALL be recorded in the audit log as `backup_requested`, without a target account.

#### Scenario: Request
- **WHEN** an admin clicks `Back up now`
- **THEN** the tab says the backup will start within a minute, and the run appears with its outcome without a reload

#### Scenario: Already running
- **WHEN** a backup is requested or running and another request arrives
- **THEN** it is refused and no second backup starts

#### Scenario: Audit
- **WHEN** admin `ops@example.com` requests a backup
- **THEN** the audit log shows "backup_requested" with the time and the admin, and no target account

### Requirement: Restore stays on the command line
The console SHALL NOT offer to restore a backup. The `Backups` tab SHALL show the `rss:backup:restore` command and refer to the restore drill in README.

#### Scenario: No restore
- **WHEN** an admin opens the `Backups` tab
- **THEN** there is no restore action, and the tab names the restore command

### Requirement: No link back to the settings
The admin console SHALL NOT show a `« Settings` link in its left pane; the main navigation leads to the settings.

#### Scenario: Open the console
- **WHEN** an admin opens `/admin`
- **THEN** the left pane shows no `« Settings` link, and the `Settings` item of the main navigation leads to the settings page
