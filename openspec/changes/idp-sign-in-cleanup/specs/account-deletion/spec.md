# Spec Delta

## ADDED Requirements

### Requirement: A deleted OIDC account leaves its sign-in cleanup entry
Deleting an account that signed in through OIDC SHALL leave a cleanup entry for the identity provider as its only trace, besides the audit entry an administrator's deletion records: the identity, provider user ID, name, email, last sign-in, deletion time and deleter, and nothing of what the account owned. The entry SHALL be removed when the operator marks it done or when that identity signs in again. Deleting the local account SHALL leave no entry.

#### Scenario: The user deletes the account
- **WHEN** an OIDC user with feeds, starred posts and a newsletter deletes their account
- **THEN** none of that data remains and one cleanup entry holds the identity, provider user ID, name, email, last sign-in, deletion time and the user as deleter

#### Scenario: An administrator deletes the account
- **WHEN** an administrator deletes an OIDC account
- **THEN** the account's data is deleted as on self-deletion, one cleanup entry exists, and the audit log keeps the deletion entry as before

#### Scenario: Local account
- **WHEN** the local account from the environment deletes itself
- **THEN** no cleanup entry exists