## MODIFIED Requirements

### Requirement: Suspension ends existing access
When an account is suspended, its open sessions and remember cookies SHALL stop working on their next request. Its public favorites page and feed SHALL return 404, and no digest or other email except the account deletion notice SHALL be sent to it.

#### Scenario: Open session
- **WHEN** a user is browsing and an admin suspends them
- **THEN** their next page request lands on the login page with "This account is suspended."

#### Scenario: Starred feed
- **WHEN** a feed reader requests a suspended account's public `/<id>/favorites.xml`
- **THEN** it gets a 404
