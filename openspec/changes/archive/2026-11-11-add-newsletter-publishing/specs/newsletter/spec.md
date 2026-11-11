# Spec Delta

## ADDED Requirements

### Requirement: Each newsletter has a unique name
The Newsletter settings menu SHALL let a user set their newsletter's name, 3 to 60 characters. A handle SHALL be derived from it: lower-cased, letters reduced to a-z, spaces and other separators turned into one underscore, and other characters dropped. Handles SHALL be unique across the installation, first come first served. The menu SHALL show the resulting handle before saving.

#### Scenario: Handle from the name
- **WHEN** a user saves the name "Running On Clouds"
- **THEN** the handle is `running_on_clouds`

#### Scenario: Taken
- **WHEN** another user's newsletter has the handle `running_on_clouds` and a user saves the name "Running on clouds!"
- **THEN** it is refused with "This name is already taken." and nothing changes

#### Scenario: Reserved or too short
- **WHEN** a user saves a name whose handle is `postmaster`, `abuse`, `admin`, the local part of the installation's sender address, or shorter than 3 characters
- **THEN** it is refused with a message saying the name can't be used

### Requirement: A renamed newsletter keeps its previous handle for a while
Renaming SHALL be allowed. The previous handle SHALL stay reserved for the same newsletter for 90 days, during which no other newsletter can take it, and the newsletter itself can take it back. After 90 days it SHALL be free again.

#### Scenario: Rename
- **WHEN** a user renames "Running On Clouds" to "Cloud Notes"
- **THEN** the handle is `cloud_notes`, and for 90 days another user saving "Running On Clouds" is refused as taken

#### Scenario: Taking it back
- **WHEN** the same user renames the newsletter back to "Running On Clouds" within the 90 days
- **THEN** the handle is `running_on_clouds` again

## MODIFIED Requirements

### Requirement: Each user has one current edition
Each user SHALL have exactly one current edition, numbered one higher than their last sent edition, starting at 1. Only the current edition SHALL be editable. The newsletter page at `/newsletter` SHALL show the current edition's number, subject, template choice, free text, link section, and the `Preview` and `Send` actions.

#### Scenario: First visit
- **WHEN** a user who named their newsletter "Running On Clouds" and never sent an edition opens `/newsletter`
- **THEN** edition 1 is shown with an empty link section, an empty free text and the subject "Running On Clouds #1"

#### Scenario: Before a name
- **WHEN** a user without a newsletter name opens `/newsletter` for the first time
- **THEN** edition 1 has the subject "Newsletter #1"

#### Scenario: After sending
- **WHEN** a user sends edition 3 and opens `/newsletter`
- **THEN** edition 4 is shown, empty, and edition 3 is listed under past editions

### Requirement: Templates shape the edition
A user SHALL be able to keep up to four templates in the Newsletter settings menu, each with a template name, a header text, a footer text, an accent colour and a link layout of `List` or `Cards`. The template name SHALL only tell the user's templates apart and SHALL NOT appear in editions. Every edition SHALL be headed with the newsletter name, whatever template it uses. Until one is saved, a built-in `Default` template SHALL be used. The current edition SHALL use the chosen template, the first one by default. Saving a fifth template SHALL be refused.

#### Scenario: Pick a template
- **WHEN** a user has the templates "Weekly" (layout `List`) and "Deep dive" (layout `Cards`) and picks "Deep dive" for the current edition
- **THEN** the preview shows the links as cards with pictures, in "Deep dive"'s accent colour, header and footer

#### Scenario: Heading
- **WHEN** the newsletter "Running On Clouds" previews an edition with the template "Deep dive"
- **THEN** the edition is headed "Running On Clouds", and "Deep dive" appears nowhere in it

#### Scenario: Fifth template
- **WHEN** a user with four templates tries to save another one
- **THEN** it is refused with "You can keep at most 4 templates." and nothing is saved

#### Scenario: Template deleted
- **WHEN** the template chosen for the current edition is deleted
- **THEN** the current edition uses the first remaining template, or `Default` when none is left

#### Scenario: Unsafe input
- **WHEN** a template's header text contains `<script>` or HTML markup
- **THEN** it is shown as plain text in the mail and the preview, and no markup from it is rendered

### Requirement: The preview shows the edition as sent
`Preview` SHALL open the current edition in a new tab as the HTML that recipients will receive, with the chosen template, subject, free text and links. The unsubscribe link SHALL be shown as a placeholder that does nothing. The preview SHALL be visible only to the edition's owner.

#### Scenario: Preview
- **WHEN** a user with two links and a free text clicks `Preview`
- **THEN** a new tab shows the newsletter name, header, free text, both links in the template's layout and the footer

#### Scenario: Another user
- **WHEN** user B requests user A's preview URL
- **THEN** the response is 404

#### Scenario: No plain-text link
- **WHEN** a user opens the newsletter page or a past edition
- **THEN** no `Plain text` link is offered

### Requirement: An edition is sent to the confirmed recipients
`Send` SHALL ask for confirmation, naming the number of confirmed recipients. Sending SHALL require a newsletter name, at least one link, at least one confirmed recipient and a verified email on the user's account. Otherwise `Send` SHALL be disabled with the missing item named. Once confirmed, the edition SHALL be frozen with its rendered content and sent date, and a new empty current edition SHALL start.

#### Scenario: Send
- **WHEN** a user with three confirmed recipients and two pending ones sends edition 1
- **THEN** the dialog says it goes to 3 recipients, each of the three gets one mail, the pending ones get none, and edition 2 starts empty

#### Scenario: Nothing to send
- **WHEN** the newsletter has no name, the current edition has no links, or the user has no confirmed recipient, or no verified email
- **THEN** `Send` is disabled and the page says which of these is missing

#### Scenario: Double click
- **WHEN** a user submits `Send` twice in quick succession
- **THEN** the edition is sent once and each recipient gets one mail

### Requirement: Edition mails are personal and safe to receive
Each recipient SHALL get a separate message, with no other recipient's address visible. The message SHALL have an HTML and a plain-text part, the edition's subject, the newsletter name as sender name, the user's verified email as reply address, a personal unsubscribe link, and `List-Unsubscribe` and `List-Unsubscribe-Post` headers. The sender address SHALL be `<handle>@<NEWSLETTER_FROM_DOMAIN>` when the operator set that domain, and the installation's sender address otherwise. It SHALL load no remote resources other than the link pictures.

#### Scenario: Headers
- **WHEN** an edition is sent to `a@example.com` by a user whose verified email is `curator@example.org`
- **THEN** the message to `a@example.com` has only that address in `To`, `Reply-To: curator@example.org`, and a `List-Unsubscribe` URL that unsubscribes only `a@example.com`

#### Scenario: Plain-text part
- **WHEN** the message is viewed in a plain-text mail client
- **THEN** it shows the free text, each link's title and URL, the footer and the unsubscribe URL

#### Scenario: Newsletter address
- **WHEN** `NEWSLETTER_FROM_DOMAIN=news.example.com` and the newsletter "Running On Clouds" sends an edition
- **THEN** the message is from `Running On Clouds <running_on_clouds@news.example.com>`

#### Scenario: No newsletter domain
- **WHEN** `NEWSLETTER_FROM_DOMAIN` is unset and `MAIL_FROM_ADDRESS=rss@example.org`
- **THEN** the message is from `Running On Clouds <rss@example.org>`

### Requirement: Past editions are read-only
The newsletter page SHALL list the sent editions, newest first, with number, subject, sent date and recipient count. Opening one SHALL show its frozen content as it was sent, together with its delivery counts. Past editions, their links and their content SHALL NOT be changeable by any request; only whether an edition is published in the public archive SHALL be changeable. Later changes to templates SHALL NOT change past editions.

#### Scenario: View a past edition
- **WHEN** a user opens edition 2 from the list of past editions
- **THEN** the content sent in edition 2 is shown, with no edit, remove, enhance or send controls

#### Scenario: Change attempt
- **WHEN** a request tries to change the free text of, or remove a link from, a sent edition
- **THEN** it is rejected and the edition is unchanged

#### Scenario: Template edited later
- **WHEN** the template used by edition 2 gets a new accent colour
- **THEN** edition 2 still shows the colour it was sent with

#### Scenario: Hiding changes nothing else
- **WHEN** a user hides edition 2 from the archive
- **THEN** its subject, text, links, content and delivery counts are unchanged

### Requirement: The newsletter is part of the account export and deletion
The account export SHALL include the newsletter's name, handle, introduction and archive toggle, the user's templates, every edition with its subject, free text, links, template, sent date and published state, and the recipients with their status and confirmation and unsubscribe times. Deleting an account SHALL delete all of the user's newsletter data, including queued deliveries that were not sent yet, its public archive and its handles, which become free at once.

#### Scenario: Export
- **WHEN** a user with one sent edition and two recipients downloads their data
- **THEN** the file contains the newsletter's name and archive toggle, the edition with its links and published state, and the two recipients with their status

#### Scenario: Deletion during delivery
- **WHEN** a user deletes their account while an edition is still being delivered
- **THEN** no further messages of that edition are sent

#### Scenario: Handle freed
- **WHEN** the account of "Running On Clouds" is deleted
- **THEN** its archive returns 404 and another user can take the name
