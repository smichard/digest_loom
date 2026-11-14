# Spec Delta

## MODIFIED Requirements

### Requirement: Each newsletter has a name and a permanent ID
The Newsletter settings menu SHALL let a user set their newsletter's title in a field labelled "Newsletter Title", 3 to 60 characters. Titles need not be unique: any number of newsletters MAY have the same title. Each newsletter SHALL get a unique random ID of 12 lower-case letters and digits when it is created, which SHALL NOT change when it is renamed. The menu SHALL show the sender address with the ID once the newsletter exists, and SHALL NOT show the archive link beside the title field.

#### Scenario: Name already used elsewhere
- **WHEN** another user's newsletter is titled "Weekly Links" and a user saves the title "Weekly Links"
- **THEN** the title is saved and the two newsletters have different IDs

#### Scenario: Same name, same user
- **WHEN** a user saves the title they already have
- **THEN** nothing changes and the ID stays the same

#### Scenario: Rename keeps the ID
- **WHEN** a user renames "Running On Clouds" to "Cloud Notes"
- **THEN** the newsletter keeps its ID, and the menu shows the new title

#### Scenario: Name length
- **WHEN** a user saves a title of two characters or of 61 characters
- **THEN** it is refused and nothing changes

#### Scenario: Names without letters
- **WHEN** a user saves the title "!!!"
- **THEN** it is saved, as it is 3 characters long

#### Scenario: Label and addresses
- **WHEN** a user with a saved newsletter opens the Newsletter settings menu
- **THEN** the field is labelled "Newsletter Title", a `Sender:` address is shown under it, and no `Archive:` line is shown there

## ADDED Requirements

### Requirement: Editions show the author byline
When the owner has set an author name, a profile picture or a LinkedIn profile, the edition mail and the edition's public page SHALL show them as a byline: the picture, the name, and the name linked to the LinkedIn profile when there is one. Parts the owner has not set SHALL be left out, and an owner who set none SHALL get no byline. The sender name of the mail SHALL stay the newsletter title.

#### Scenario: Full byline
- **WHEN** the owner has set the name "Jane Doe", a picture and a LinkedIn profile and sends an edition
- **THEN** the mail shows the picture and "Jane Doe" linked to the profile, and the From name is the newsletter title

#### Scenario: Name only
- **WHEN** the owner has set only a name
- **THEN** the byline shows the name without a picture or link

#### Scenario: Nothing set
- **WHEN** the owner has set no author details
- **THEN** the mail and the edition page show no byline
