# Spec Delta

## MODIFIED Requirements

### Requirement: Edition mails are personal and safe to receive
Each recipient SHALL get a separate message showing no other recipient. It SHALL have HTML and plain-text parts, the edition's subject, the newsletter name as sender name, the user's verified email as reply address, a personal unsubscribe link, and `List-Unsubscribe` and `List-Unsubscribe-Post` headers. The sender address SHALL be `<newsletter id>@<NEWSLETTER_FROM_DOMAIN>` when that domain is set, else the installation's sender address. It SHALL load no remote resources but the link pictures.

#### Scenario: Headers
- **WHEN** an edition is sent to `a@example.com` by a user whose verified email is `curator@example.org`
- **THEN** the message to `a@example.com` has only that address in `To`, `Reply-To: curator@example.org`, and a `List-Unsubscribe` URL that unsubscribes only `a@example.com`

#### Scenario: Plain-text part
- **WHEN** the message is viewed in a plain-text mail client
- **THEN** it shows the free text, each link's title and URL, the footer and the unsubscribe URL

#### Scenario: Newsletter address
- **WHEN** `NEWSLETTER_FROM_DOMAIN=news.example.com` and the newsletter "Running On Clouds" with the ID `k3x9m2q7wz4a` sends an edition
- **THEN** the message is from `Running On Clouds <k3x9m2q7wz4a@news.example.com>`

#### Scenario: Same name, different senders
- **WHEN** two newsletters are both named "Running On Clouds" and both send an edition
- **THEN** each message is from its own newsletter's ID address

#### Scenario: No newsletter domain
- **WHEN** `NEWSLETTER_FROM_DOMAIN` is unset and `MAIL_FROM_ADDRESS=rss@example.org`
- **THEN** the message is from `Running On Clouds <rss@example.org>`

### Requirement: The newsletter is part of the account export and deletion
The account export SHALL include the newsletter's ID, name, introduction and archive toggle, the user's templates, every edition with its subject, free text, links, template, sent date and published state, and the recipients with their status and confirmation and unsubscribe times. Deleting an account SHALL delete all of the user's newsletter data, including queued deliveries that were not sent yet and its public archive.

#### Scenario: Export
- **WHEN** a user with one sent edition and two recipients downloads their data
- **THEN** the file contains the newsletter's ID, name and archive toggle, the edition with its links and published state, and the two recipients with their status

#### Scenario: Deletion during delivery
- **WHEN** a user deletes their account while an edition is still being delivered
- **THEN** no further messages of that edition are sent

#### Scenario: Handle freed
- **WHEN** the account of "Running On Clouds" is deleted
- **THEN** its archive returns 404, and nothing of the newsletter remains

## REMOVED Requirements

### Requirement: Each newsletter has a unique name
**Reason**: A name is a title, not an identity. Newsletters are told apart by an ID instead, so two newsletters may share a name.
**Migration**: None for users. Names saved before this change stay as they are; the handle derived from each is dropped.

### Requirement: A renamed newsletter keeps its previous handle for a while
**Reason**: There are no handles to reserve. The archive and sender address use the ID, which a rename does not change.
**Migration**: None. Links to the archive stay valid after a rename because they are found by ID.

## ADDED Requirements

### Requirement: Each newsletter has a name and a permanent ID
The Newsletter settings menu SHALL let a user set their newsletter's name, 3 to 60 characters. Names need not be unique: any number of newsletters MAY have the same name. Each newsletter SHALL get a unique random ID of 12 lower-case letters and digits when it is created, which SHALL NOT change when it is renamed. The menu SHALL show the sender address and the archive link with the ID once the newsletter exists.

#### Scenario: Name already used elsewhere
- **WHEN** another user's newsletter is named "Weekly Links" and a user saves the name "Weekly Links"
- **THEN** the name is saved and the two newsletters have different IDs

#### Scenario: Same name, same user
- **WHEN** a user saves the name they already have
- **THEN** nothing changes and the ID stays the same

#### Scenario: Rename keeps the ID
- **WHEN** a user renames "Running On Clouds" to "Cloud Notes"
- **THEN** the newsletter keeps its ID, and the menu shows the new name

#### Scenario: Name length
- **WHEN** a user saves a name of two characters or of 61 characters
- **THEN** it is refused and nothing changes

#### Scenario: Names without letters
- **WHEN** a user saves the name "!!!"
- **THEN** it is saved, as it is 3 characters long

### Requirement: Existing newsletters get an ID
When this change is deployed, every existing newsletter SHALL be given its own ID. Their archive links of the form `/n/<handle>` SHALL no longer work, and later editions SHALL be sent from the ID address when `NEWSLETTER_FROM_DOMAIN` is set. Stored editions, recipients, templates and the archive toggle SHALL stay as they were.

#### Scenario: Migrated newsletter
- **WHEN** the newsletter "Running On Clouds" with two sent editions and ten recipients exists before the deploy
- **THEN** after it, the newsletter has an ID, the editions and recipients are unchanged, and `/n/running_on_clouds` returns 404

#### Scenario: Same name before the deploy
- **WHEN** two newsletters could not share a name before and now do
- **THEN** each has a different ID and neither is affected by the other
