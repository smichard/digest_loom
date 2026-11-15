# account-suspension Specification

## Purpose
Defines what happens to an account an administrator has suspended: it loses all access and stops receiving anything, while its data is kept so the suspension can be lifted.

## Requirements

### Requirement: Suspended accounts cannot sign in
A suspended account SHALL be refused by every sign-in method (local, OIDC and email link) with "This account is suspended." No session SHALL be created. For email links, the refusal SHALL be shown on the confirmation page and SHALL NOT reveal the suspension in the response to a link request.

#### Scenario: OIDC
- **WHEN** a suspended OIDC user signs in through the provider
- **THEN** the login page shows "This account is suspended." and they are not signed in

#### Scenario: Email link request
- **WHEN** a link is requested for a suspended email account
- **THEN** the response is the usual "Check your inbox" message and no link is sent

### Requirement: Suspension ends existing access
When an account is suspended, its open sessions and remember cookies SHALL stop working on their next request. Its public favorites page and feed SHALL return 404, and no digest or other email except the account deletion notice SHALL be sent to it.

#### Scenario: Open session
- **WHEN** a user is browsing and an admin suspends them
- **THEN** their next page request lands on the login page with "This account is suspended."

#### Scenario: Starred feed
- **WHEN** a feed reader requests a suspended account's public `/<id>/favorites.xml`
- **THEN** it gets a 404

### Requirement: Suspension keeps the data
Suspending SHALL NOT delete or change the account's feeds, stars, share list or settings, and the feeds it follows SHALL stay followed. Unsuspending SHALL restore normal access, with the account's data unchanged.

#### Scenario: Unsuspend
- **WHEN** an admin unsuspends an account that had 30 feeds and 200 stars
- **THEN** the user can sign in and finds their 30 feeds and 200 stars
