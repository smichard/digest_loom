# account-email Specification

## Purpose
Gives every account at most one contact email and records whether the application may rely on it, so features that send email to users (digests, billing, account notices) only reach addresses their owners have confirmed.

## Requirements

### Requirement: Accounts record whether their email is verified
Each account SHALL have at most one contact email and SHALL record whether and when it was verified. Email sent to a user for anything other than verifying an address SHALL only go to a verified address.

#### Scenario: Email account
- **WHEN** a user signs up by email link
- **THEN** their account email is verified from that moment

#### Scenario: Unverified address
- **WHEN** an account has an email that is not verified
- **THEN** the account deletion notice is not sent to it

### Requirement: OIDC email follows the provider
An OIDC account's email and its verified state SHALL be taken from the provider on every OIDC sign-in. The email SHALL count as verified only when the provider marks it verified, and SHALL NOT be editable in the application.

#### Scenario: Provider verified
- **WHEN** an OIDC user signs in and the provider returns `email_verified: true` for `frank@example.com`
- **THEN** the account's email is `frank@example.com` and it is verified

#### Scenario: Provider changes the address
- **WHEN** the provider later returns `frank@new.example` without `email_verified`
- **THEN** the account's email is `frank@new.example` and it is not verified

#### Scenario: Read-only for OIDC
- **WHEN** an OIDC user opens the Account menu
- **THEN** the email is shown with "Managed by <OIDC button label>" and cannot be changed

### Requirement: Adding or changing an email needs confirmation
Local and email accounts SHALL be able to enter a new contact email in the Account menu when transactional email is configured. The application SHALL send a confirmation link valid for 24 hours to the new address, and the address SHALL change only when that link is confirmed while signed in as the same account.

#### Scenario: Local account adds an address
- **WHEN** the local account enters `admin@example.com` and confirms the link it receives
- **THEN** the account email is `admin@example.com` and verified

#### Scenario: Not confirmed
- **WHEN** a user enters a new address and never confirms it
- **THEN** the account email stays as it was

#### Scenario: Confirmed by another account
- **WHEN** the confirmation link is opened while signed in as a different account
- **THEN** nothing changes and the page says the link belongs to another account

### Requirement: Changing an email account's address changes its sign-in address
For an email account, a confirmed change SHALL also change the address used to sign in. The change SHALL be refused when another email account already signs in with the new address.

#### Scenario: Sign-in address moves
- **WHEN** email user `gina@old.example` confirms the change to `gina@new.example`
- **THEN** sign-in links for `gina@new.example` sign into her account and `gina@old.example` has no account

#### Scenario: Address taken
- **WHEN** a user confirms a change to an address another email account signs in with
- **THEN** the change is refused with "This address is already used by another account."

### Requirement: The old address is told about a change
When a verified email is replaced, the application SHALL send a notice to the old address saying which address replaced it, without a link that undoes the change.

#### Scenario: Notice
- **WHEN** a user with verified email `hal@old.example` confirms the change to `hal@new.example`
- **THEN** `hal@old.example` receives an email saying the account's email is now `hal@new.example`
