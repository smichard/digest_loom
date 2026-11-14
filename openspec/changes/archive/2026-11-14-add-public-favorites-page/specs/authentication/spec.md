# Spec Delta

## MODIFIED Requirements

### Requirement: Account menu
The settings page SHALL have an `Account` menu. It SHALL show the signed-in user's name, the sign-in method, the contact email and whether it is verified, for accounts that have newsletters or the favorites page the author details directly below the email, the time zone directly below them (below the email for other accounts), "Download my data", "Delete account" and "Sign out". The starred posts feed URL and its "Regenerate feed URL" button SHALL be in the Favorites menu, not here.

#### Scenario: Account menu
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** the menu shows their name, "Local account", "Email link" or the OIDC button label, "Download my data" and "Delete account", and no feed URL

#### Scenario: Contact email
- **WHEN** an email account user `dana@example.org` opens `/settings/account`
- **THEN** the menu shows `dana@example.org` marked as verified

#### Scenario: Author details below the email
- **WHEN** a signed-in user whose plan includes newsletters or the favorites page opens `/settings/account`
- **THEN** below the email are, in this order, "Your name", "Profile picture" and "LinkedIn profile", and the time zone selector follows them

#### Scenario: No newsletters
- **WHEN** a user whose plan has neither newsletters nor the favorites page opens `/settings/account`
- **THEN** the menu shows no author details and the time zone sits directly below the email

#### Scenario: Time zone below the email
- **WHEN** a signed-in user opens `/settings/account`
- **THEN** a time zone selector with all IANA time zones sits below the email and the author details when shown, showing the saved zone, or the browser's zone when none was saved

#### Scenario: Feed in the Favorites menu
- **WHEN** a signed-in user opens `/settings/favorites`
- **THEN** their personal `/favorites?token=…` URL is shown there with a copy button and a "Regenerate feed URL" button

#### Scenario: Saving the time zone
- **WHEN** a user chooses `Europe/Berlin` and saves
- **THEN** it is stored for the account, the Digest menu shows "All times shown in Europe/Berlin.", and the Digest menu has no time zone selector

#### Scenario: Invalid time zone
- **WHEN** a request saves a time zone that is not an IANA identifier
- **THEN** it is refused and the saved time zone is unchanged
