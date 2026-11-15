## MODIFIED Requirements

### Requirement: Deletion ends every session of the account
After deletion, every browser signed in as that account SHALL be signed out on its next request, including browsers with a remember cookie. The account's public favorites page and feed SHALL return 404.

#### Scenario: Second browser
- **WHEN** a user is signed in on a phone and deletes the account on a laptop
- **THEN** the phone's next page request redirects to the login page

#### Scenario: Starred feed URL
- **WHEN** a feed reader requests the deleted account's public `/<id>/favorites.xml` address
- **THEN** it gets a 404
