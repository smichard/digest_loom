# Spec Delta

## ADDED Requirements

### Requirement: Sign-ins to remove tab
While OIDC is configured, the console SHALL have a `Sign-ins` tab listing the pending cleanup entries oldest first with their name, email, provider user ID, last sign-in and deletion time, and the number of entries. It SHALL offer the list as a CSV download, and marking one entry or every listed entry as removed. Without OIDC the tab SHALL be absent and its endpoints SHALL answer 404.

#### Scenario: Configured
- **WHEN** OIDC is configured and two entries are pending
- **THEN** the tab lists both oldest first and shows that there are two, and the CSV contains both

#### Scenario: Nothing pending
- **WHEN** OIDC is configured and no entry is pending
- **THEN** the tab is shown and says there is nothing to remove

#### Scenario: Not configured
- **WHEN** OIDC is not configured
- **THEN** the console has no `Sign-ins` tab and its endpoints answer 404

## MODIFIED Requirements

### Requirement: Audit log
Every admin action SHALL be recorded with the time, the administrator's name and email, the target account's ID, name and email at that time, the action, the reason or the old and new values, and the admin's IP. An action with no target account SHALL record empty target fields. The console SHALL show the log newest first. Entries SHALL be kept when the target or the admin account is deleted, and SHALL NOT be editable or deletable through the application.

#### Scenario: Recorded suspension
- **WHEN** admin `ops@example.com` suspends `spam@example.net` with reason "Bulk sign-ups"
- **THEN** the audit log shows that entry with the time, both addresses, "suspended" and the reason

#### Scenario: After deletion
- **WHEN** an admin deletes an account
- **THEN** the log keeps the deletion entry with the deleted account's name and email

#### Scenario: No target account
- **WHEN** an admin marks sign-ins as removed at the identity provider
- **THEN** the log shows one entry per marking with the time, the admin, `sign_in_removed` and empty target fields