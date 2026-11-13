# Spec Delta

## ADDED Requirements

### Requirement: The newsletter keeps one design
A newsletter SHALL have one design (see `newsletter-design`) that every edition is rendered with. Editions SHALL NOT have a template choice, and users SHALL NOT be able to keep named templates. Every edition SHALL be headed with the newsletter name when the title block is on.

#### Scenario: One design
- **WHEN** a user opens `/newsletter` or the Newsletter settings menu
- **THEN** no template select or template list is offered, and the design editor is in the settings menu

## MODIFIED Requirements

### Requirement: Each user has one current edition
Each user SHALL have exactly one current edition, numbered one higher than their last sent edition, starting at 1. Only the current edition SHALL be editable. The newsletter page at `/newsletter` SHALL show the current edition's number, subject, free text, link section, and the `Preview` and `Send` actions.

#### Scenario: First visit
- **WHEN** a user who named their newsletter "Running On Clouds" and never sent an edition opens `/newsletter`
- **THEN** edition 1 is shown with an empty link section, an empty free text and the subject "Running On Clouds #1"

#### Scenario: Before a name
- **WHEN** a user without a newsletter name opens `/newsletter` for the first time
- **THEN** edition 1 has the subject "Newsletter #1"

#### Scenario: After sending
- **WHEN** a user sends edition 3 and opens `/newsletter`
- **THEN** edition 4 is shown, empty, and edition 3 is listed under past editions

### Requirement: The free text is optional and saved
The current edition SHALL have a free text field of up to 5000 characters, shown in the mail as the design's body text block, by default above the link section. Changes SHALL be saved on the server automatically, so they are kept after a reload and on other devices. An empty free text SHALL be left out of the mail.

#### Scenario: Edit and reload
- **WHEN** a user writes a free text, waits for it to be saved and reloads `/newsletter`
- **THEN** the text is shown

#### Scenario: Empty text
- **WHEN** an edition with an empty free text is previewed
- **THEN** the preview has no free text block

### Requirement: The preview shows the edition as sent
`Preview` SHALL open the current edition in a new tab as the HTML that recipients will receive, with the design, subject, free text and links. The unsubscribe link SHALL be shown as a placeholder that does nothing. The preview SHALL be visible only to the edition's owner.

#### Scenario: Preview
- **WHEN** a user with two links and a free text clicks `Preview`
- **THEN** a new tab shows the blocks of the design in their order, with both links in the chosen template's layout

#### Scenario: Another user
- **WHEN** user B requests user A's preview URL
- **THEN** the response is 404

#### Scenario: No plain-text link
- **WHEN** a user opens the newsletter page or a past edition
- **THEN** no `Plain text` link is offered

### Requirement: Past editions are read-only
The newsletter page SHALL list the sent editions, newest first, with number, subject, sent date and recipient count. Opening one SHALL show its frozen content as it was sent, together with its delivery counts. Past editions, their links and their content SHALL NOT be changeable by any request; only whether an edition is published in the public archive SHALL be changeable. Later changes to the design SHALL NOT change past editions.

#### Scenario: View a past edition
- **WHEN** a user opens edition 2 from the list of past editions
- **THEN** the content sent in edition 2 is shown, with no edit, remove, enhance or send controls

#### Scenario: Change attempt
- **WHEN** a request tries to change the free text of, or remove a link from, a sent edition
- **THEN** it is rejected and the edition is unchanged

#### Scenario: Template edited later
- **WHEN** the design used by edition 2 gets a new accent colour
- **THEN** edition 2 still shows the colour it was sent with

#### Scenario: Hiding changes nothing else
- **WHEN** a user hides edition 2 from the archive
- **THEN** its subject, text, links, content and delivery counts are unchanged

### Requirement: The newsletter is part of the account export and deletion
The account export SHALL include the newsletter's ID, name, introduction and archive toggle, the design (template, block order, tagline, closing text, footer, accent colour and header image address), every edition with its subject, free text, links, sent date and published state, and the recipients with their status and confirmation and unsubscribe times. Deleting an account SHALL delete all of the user's newsletter data, including the design header image, queued deliveries that were not sent yet and its public archive.

#### Scenario: Export
- **WHEN** a user with one sent edition and two recipients downloads their data
- **THEN** the file contains the newsletter's ID, name and archive toggle, the design, the edition with its links and published state, and the two recipients with their status

#### Scenario: Deletion during delivery
- **WHEN** a user deletes their account while an edition is still being delivered
- **THEN** no further messages of that edition are sent

#### Scenario: Archive gone after deletion
- **WHEN** the account of "Running On Clouds" is deleted
- **THEN** its archive returns 404, and nothing of the newsletter remains, including the design header image

### Requirement: Edition mail ends with the brand footer
Below the newsletter footer block (when on) and the unsubscribe link, the HTML part of an edition mail SHALL show the brand footer: the Digest Loom logo, the postal address, a copyright line with the current year and a link to `https://digestloom.app`. The plain-text part SHALL end with the address, the copyright line and the same address. The logo SHALL be embedded in the message and have alternative text.

#### Scenario: Footer
- **WHEN** an edition is sent
- **THEN** its HTML ends with the logo, the address, "© <current year> Digest Loom" and a link to `https://digestloom.app`, and its text part ends with the address, the copyright line and `https://digestloom.app`

#### Scenario: Images off
- **WHEN** a mail client does not show images
- **THEN** the address, the copyright line and the link are still readable

#### Scenario: Unsubscribe stays reachable
- **WHEN** an edition is sent
- **THEN** the unsubscribe link is above the brand footer and still unsubscribes only that recipient

## REMOVED Requirements

### Requirement: Templates shape the edition
**Reason**: Replaced by three predefined templates and one customizable design per newsletter (`newsletter-design`).
**Migration**: Each user's first template becomes their design; other templates are removed. Sent editions are unchanged.
