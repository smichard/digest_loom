# email-sign-in Specification

## Purpose
Lets people sign up and sign in with nothing but an email address, through single-use links sent to that address, so a hosted installation can admit users without an operator creating accounts and without storing passwords.

## Requirements

### Requirement: Email sign-in is opt-in
Email sign-in SHALL be available only when `AUTH_EMAIL_ENABLED=true` and transactional email is configured. Otherwise the login page SHALL NOT show the email form, and the email-link endpoints SHALL respond with 404.

#### Scenario: Not enabled
- **WHEN** `AUTH_EMAIL_ENABLED` is not set and a visitor opens `/login`
- **THEN** the page shows only the local and OIDC options configured today, and `POST /auth/email` returns 404

#### Scenario: Enabled without a mailer
- **WHEN** `AUTH_EMAIL_ENABLED=true` but no mailer is configured
- **THEN** the login page does not show the email form

#### Scenario: Enabled
- **WHEN** `AUTH_EMAIL_ENABLED=true` and a mailer is configured
- **THEN** the login page shows an email address field with a "Send sign-in link" button

### Requirement: Requesting a sign-in link
Submitting an email address SHALL send a single-use sign-in link to that address if the address may sign in. The response SHALL be the same whether or not the address has an account or may sign in, so it does not reveal which addresses are known. Addresses SHALL be compared after trimming and lowercasing.

#### Scenario: Known address
- **WHEN** a visitor requests a link for `Alice@Example.com ` and an email account `alice@example.com` exists
- **THEN** one email with a sign-in link is sent to `alice@example.com`, and the page says "Check your inbox. If this address may sign in, a link is on its way."

#### Scenario: Address not allowed
- **WHEN** a visitor requests a link for an address that has no account and is not admitted by the allowlist
- **THEN** no email is sent and the page shows the same message as for a known address

#### Scenario: Invalid address
- **WHEN** a visitor submits `not-an-address`
- **THEN** the form shows "Enter a valid email address." and no email is sent

### Requirement: Who may sign in by email
An address SHALL be admitted when `AUTH_EMAIL_ALLOW_ALL=true`, or when it, or its domain written as `@domain`, is listed in the comma-separated `AUTH_EMAIL_ALLOWED`. Without either setting nobody SHALL be admitted. The check SHALL run on every link request and every link use, so removing an address blocks its next sign-in.

#### Scenario: Domain entry
- **WHEN** `AUTH_EMAIL_ALLOWED=@example.com` and a visitor requests a link for `bob@example.com`
- **THEN** a sign-in link is sent

#### Scenario: Closed by default
- **WHEN** `AUTH_EMAIL_ENABLED=true` with neither `AUTH_EMAIL_ALLOWED` nor `AUTH_EMAIL_ALLOW_ALL`
- **THEN** no address receives a link, and the log notes that email sign-in admits nobody

#### Scenario: Removed from the allowlist
- **WHEN** `carol@example.com` has an account, is removed from `AUTH_EMAIL_ALLOWED`, and then uses a link she requested earlier
- **THEN** the sign-in is refused with "This address is not allowed to use this site." and she is not signed in

### Requirement: Sign-in links are single-use and short-lived
A sign-in link SHALL be valid for 15 minutes and SHALL sign in at most once. Requesting a new link SHALL invalidate earlier unused links for the same address. Only a hash of the link's token SHALL be stored.

#### Scenario: Expired link
- **WHEN** a link is used 16 minutes after it was sent
- **THEN** the page says "This sign-in link has expired. Request a new one." and nobody is signed in

#### Scenario: Reused link
- **WHEN** a link that already signed someone in is used again
- **THEN** the sign-in is refused with the expired-link message

#### Scenario: Newer link requested
- **WHEN** a visitor requests two links for the same address and uses the first one
- **THEN** the first link is refused and the second one still works

### Requirement: Opening a link does not sign in by itself
Opening a sign-in link SHALL show a confirmation page with the address, a "Stay signed in" checkbox and a "Sign in" button, and SHALL NOT use up the link. Only submitting that page SHALL sign in, so mail scanners that open links do not consume them. The link SHALL work in any browser, not only the one that requested it.

#### Scenario: Mail scanner opens the link
- **WHEN** a mail security scanner opens the link before the recipient does
- **THEN** the link is still valid and the recipient can sign in with it

#### Scenario: Other device
- **WHEN** a visitor requests a link on a laptop and opens it on a phone and confirms
- **THEN** the phone is signed in

### Requirement: First sign-in creates the account
Using a valid link for an admitted address without an account SHALL create an email account for that address, with the address as its verified email and the part before `@` as its name, and sign it in. An email account SHALL be separate from local and OIDC accounts that have the same address.

#### Scenario: New user
- **WHEN** `AUTH_EMAIL_ALLOW_ALL=true` and `dana@example.org` confirms her first sign-in link
- **THEN** an `email` account for `dana@example.org` named `dana` exists with a verified email, she is signed in and sees "No feeds yet."

#### Scenario: Same address as an OIDC user
- **WHEN** an OIDC account with email `erin@example.com` exists and `erin@example.com` signs in by email link
- **THEN** a separate email account is created and the OIDC account's data is not visible to it

### Requirement: Sign-in link requests are throttled
Link requests SHALL be limited to 3 emails per address per 15 minutes and 10 requests per client IP per 15 minutes. Requests over a limit SHALL get the same response as accepted ones but SHALL NOT send email.

#### Scenario: Fourth request for one address
- **WHEN** a visitor requests a link for the same address four times within 15 minutes
- **THEN** only three emails are sent and every response shows the same message

### Requirement: Remembered email sessions expire
For email accounts, a "Stay signed in" cookie SHALL be honoured for at most `AUTH_EMAIL_SESSION_DAYS` (default 30) after the last sign-in by link. After that the browser SHALL be asked to sign in again.

#### Scenario: Old remember cookie
- **WHEN** an email user last signed in by link 31 days ago and returns with a remember cookie
- **THEN** they are sent to the login page
