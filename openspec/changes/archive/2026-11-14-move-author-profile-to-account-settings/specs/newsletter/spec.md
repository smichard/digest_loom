# Spec Delta

## ADDED Requirements

### Requirement: The byline comes from the account
Editions, the edition mail and the public pages SHALL take the byline from the author details in the owner's Account menu. Details that existed on the newsletter before they moved to the Account menu SHALL be kept, with their picture. A sent edition SHALL keep the byline it was sent with.

#### Scenario: Sending
- **WHEN** an owner has saved "Jane Doe" and a picture in the Account menu and sends an edition
- **THEN** the mail shows the picture and "Jane Doe", as it did when they were set in the Newsletter menu

#### Scenario: Changed after sending
- **WHEN** the owner changes their name in the Account menu after edition 1 was sent
- **THEN** edition 1's public page keeps the old name and edition 2 is sent with the new one

#### Scenario: Existing details
- **WHEN** an owner who set a name and a picture in the Newsletter menu before this change opens the Account menu
- **THEN** the same name and picture are shown there and the edition mail still shows them

#### Scenario: Not entered
- **WHEN** the owner has set no author details
- **THEN** the mail and the edition page show no byline
