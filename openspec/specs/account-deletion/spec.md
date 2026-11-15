# account-deletion Specification

## Purpose
Lets every user permanently delete their account and everything stored for it, without involving the operator, while feeds that other users still follow keep working.

## Requirements

### Requirement: Delete account
The Account menu SHALL offer "Delete account" on every installation. It SHALL explain that the deletion is permanent and suggest "Download my data" first. The deletion SHALL happen only after the user types their account name exactly as shown and confirms.

#### Scenario: Confirmed
- **WHEN** user `dana` types `dana` and confirms "Delete account"
- **THEN** the account is deleted and the browser lands on the login page

#### Scenario: Wrong confirmation
- **WHEN** a user types a name that does not match their account name
- **THEN** nothing is deleted and the form shows "Type your account name to confirm."

### Requirement: Deletion removes everything the user owns
Deleting an account SHALL remove the user's feeds list, starred posts, share list, settings, pending sign-in and confirmation links, and their stored thumbnail copies. It SHALL NOT remove shared feeds or posts that other users still follow. Feeds left without followers SHALL be handled as when the last follower removes them.

#### Scenario: Shared feed kept
- **WHEN** users A and B follow the same feed and A deletes their account
- **THEN** B still sees the feed's posts, and A's stars, share list and settings no longer exist

#### Scenario: Last follower
- **WHEN** a user who alone follows a feed deletes their account
- **THEN** the feed is no longer fetched and is removed after the usual grace period

#### Scenario: Thumbnail copies
- **WHEN** a user with starred posts that have thumbnails deletes their account
- **THEN** their copies under the starred and shared storage folders are gone, and other users' copies of the same posts remain

### Requirement: Deletion ends every session of the account
After deletion, every browser signed in as that account SHALL be signed out on its next request, including browsers with a remember cookie. The account's public favorites page and feed SHALL return 404.

#### Scenario: Second browser
- **WHEN** a user is signed in on a phone and deletes the account on a laptop
- **THEN** the phone's next page request redirects to the login page

#### Scenario: Starred feed URL
- **WHEN** a feed reader requests the deleted account's public `/<id>/favorites.xml` address
- **THEN** it gets a 404

### Requirement: Deletion is confirmed by email
When the deleted account had a verified email and transactional email is configured, the application SHALL send a notice to that address that the account and its data were deleted.

#### Scenario: Notice
- **WHEN** a user with verified email `dana@example.org` deletes their account
- **THEN** `dana@example.org` receives an email saying the account was deleted

### Requirement: Deleting the local account starts it empty
For the local account from the environment, deletion SHALL remove its data as for any account. Signing in again with the configured credentials SHALL create a new, empty local account.

#### Scenario: Local account
- **WHEN** the local account `admin` deletes itself and signs in again with the configured password
- **THEN** it is signed in with no feeds, no stars and default settings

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
