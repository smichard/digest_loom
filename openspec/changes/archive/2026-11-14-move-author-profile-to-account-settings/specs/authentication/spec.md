# Spec Delta

## MODIFIED Requirements

### Requirement: Account menu
The settings page SHALL have an `Account` menu. It SHALL show the signed-in user's name, the sign-in method, the contact email and whether it is verified, for accounts that have newsletters the author details directly below the email, the time zone directly below them (below the email for other accounts), the personal `/favorites` URL with a copy button, a "Regenerate feed URL" button, "Download my data", "Delete account" and "Sign out".

#### Scenario: Account menu
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** the menu shows their name, "Local account", "Email link" or the OIDC button label, their `/favorites?token=…` URL, "Download my data" and "Delete account"

#### Scenario: Contact email
- **WHEN** an email account user `dana@example.org` opens `/settings/account`
- **THEN** the menu shows `dana@example.org` marked as verified

#### Scenario: Author details below the email
- **WHEN** a signed-in user whose plan includes newsletters opens `/settings/account`
- **THEN** below the email are, in this order, "Your name", "Profile picture" and "LinkedIn profile", and the time zone selector follows them

#### Scenario: No newsletters
- **WHEN** a user whose plan has no newsletters, or on an installation without newsletters, opens `/settings/account`
- **THEN** the menu shows no author details and the time zone sits directly below the email

#### Scenario: Time zone below the email
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** a time zone selector with all IANA time zones sits below the email and the author details when shown, showing the saved zone, or the browser's zone when none was saved

#### Scenario: Saving the time zone
- **WHEN** a user chooses `Europe/Berlin` and saves
- **THEN** it is stored for the account, the Digest menu shows "All times shown in Europe/Berlin.", and the Digest menu has no time zone selector

#### Scenario: Invalid time zone
- **WHEN** a request saves a time zone that is not an IANA identifier
- **THEN** it is refused and the saved time zone is unchanged
