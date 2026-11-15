# idp-sign-in-cleanup Specification

## Purpose
The application remembers which identity provider user stood behind each deleted account, so the operator can remove the unused seats at the provider by hand, without the application calling the provider's management API.

## Requirements

### Requirement: Deleting an OIDC account leaves a cleanup entry
When an account that signed in through OIDC is deleted, by the user or by an administrator, the application SHALL record its sign-in for cleanup in the same transaction as the deletion: the identity, the provider's user ID, the name and email it had, its last sign-in, the deletion time, and whether the user or an administrator deleted it. Deleting a local account SHALL NOT record an entry. A deletion that is refused SHALL record nothing.

#### Scenario: The user deletes the account
- **WHEN** an OIDC user with `dana@example.org` deletes their account
- **THEN** one entry exists with their identity, provider user ID, name, email and last sign-in, marked as deleted by the user

#### Scenario: An administrator deletes the account
- **WHEN** an administrator deletes an OIDC account
- **THEN** one entry exists, marked as deleted by an administrator

#### Scenario: Local account
- **WHEN** the local account from the environment is deleted
- **THEN** no cleanup entry is recorded

#### Scenario: Refused deletion
- **WHEN** the deletion is refused because the subscription could not be cancelled
- **THEN** no cleanup entry is recorded

### Requirement: An entry holds only what the cleanup needs
An entry SHALL hold the identity, the provider's user ID, the name, the email, the last sign-in, the deletion time and the deleter, and SHALL NOT hold any of the account's feeds, stars, share list, settings, newsletter or other content.

#### Scenario: Content stays out
- **WHEN** an account with feeds, starred posts, a share list and a newsletter is deleted
- **THEN** the list and the CSV show only the entry's fields and none of that content

### Requirement: A returning sign-in clears its entry
A successful OIDC sign-in SHALL remove any pending cleanup entry for that identity, so an identity that signs in again is never offered for removal at the provider.

#### Scenario: Coming back
- **WHEN** a user deletes their account and later signs in again with the same provider identity
- **THEN** a new empty account is created and no cleanup entry remains for that identity

### Requirement: The list never shows an identity that has an account
The cleanup list SHALL exclude every identity that currently has an account, whatever pending entries exist, and marking such an identity as removed SHALL be refused.

#### Scenario: Pending entry for a live account
- **WHEN** an entry exists for an identity that has an account
- **THEN** the entry is not listed and marking it as removed is refused

### Requirement: Marking as removed deletes the entry
Marking one entry, or every entry listed, as removed SHALL delete those entries, so their names and emails are no longer stored, and SHALL record an audit entry with the provider user ID only, without a target account and without a name or email.

#### Scenario: One entry
- **WHEN** the operator deletes the user at the provider and marks that entry as removed
- **THEN** the entry is deleted and the audit log shows `sign_in_removed` with the provider user ID and no target account

#### Scenario: All listed
- **WHEN** the operator marks every listed entry as removed
- **THEN** every listed entry is deleted, and any entry that is not listed stays

#### Scenario: Names gone
- **WHEN** an entry has been marked as removed
- **THEN** neither the list nor the CSV shows its name or email any more

### Requirement: The cleanup covers only identities that signed in here
The application SHALL list only identities that signed in to this installation and SHALL NOT call the provider's management API, delete provider users or otherwise act at the provider. The tab and the README SHALL state that identities which never signed in here are not listed, that one provider user may serve other applications, and that the provider's delete marks a user as deleted rather than removing the record, so the seat count must be checked in the billing view.

#### Scenario: Never signed in
- **WHEN** a provider user exists but never signed in to this installation
- **THEN** no cleanup entry exists for it

#### Scenario: No provider calls
- **WHEN** the operator marks entries as removed
- **THEN** the application makes no request to the identity provider

#### Scenario: Limits are stated
- **WHEN** an administrator opens the tab
- **THEN** it states the three limits above
