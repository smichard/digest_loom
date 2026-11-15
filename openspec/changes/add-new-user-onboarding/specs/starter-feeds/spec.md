# Spec Delta

## MODIFIED Requirements

### Requirement: New accounts get the starter feeds
When an account is created, at its first sign-in by any method, and the feed catalogue has no feeds, the application SHALL add the installation's starter feeds to it in the background, in the configured order. When the catalogue has feeds, the starter feeds SHALL instead be added when the user's onboarding ends and they follow no feed at that moment, whether they finished or skipped it. Seeding SHALL NOT delay or break the sign-in or the end of onboarding.

#### Scenario: First OIDC sign-in
- **WHEN** a person signs in through OIDC for the first time and their account is created
- **THEN** the sign-in completes at once and the three default feeds appear in their feed list within moments, when the catalogue is empty; with a catalogue they are added as the next scenarios describe

#### Scenario: First local sign-in
- **WHEN** the local account signs in for the first time
- **THEN** it gets the same three feeds

#### Scenario: Seeding fails
- **WHEN** the background job cannot run or fails
- **THEN** the sign-in and the account work as for any new account with no feeds

#### Scenario: Onboarding skipped
- **WHEN** a new user skips the whole onboarding and follows no feed
- **THEN** the three default feeds are added in the background

#### Scenario: Onboarding with chosen feeds
- **WHEN** a new user follows two recommended feeds and finishes onboarding
- **THEN** no starter feeds are added

#### Scenario: Nothing seeded at sign-up
- **WHEN** a new account is created and the catalogue has feeds
- **THEN** no seeding job is queued at that moment
