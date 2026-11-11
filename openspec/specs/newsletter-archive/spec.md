# newsletter-archive Specification

## Purpose
Lets a curator publish their newsletter's sent editions on a public page under the newsletter's handle, so readers without a subscription can browse and read them.

## Requirements

### Requirement: The archive is published only when the user turns it on
The Newsletter settings menu SHALL have a `Publish past editions online` toggle, off by default. While it is off, or while the newsletter has no name, the archive pages SHALL return 404. While it is on, the menu SHALL show the archive's link `<APP_URL>/n/<handle>`. Turning it off SHALL keep every edition's published state.

#### Scenario: Off by default
- **WHEN** a user named their newsletter "Running On Clouds" and never turned on the toggle
- **THEN** `/n/running_on_clouds` returns 404

#### Scenario: Turned on
- **WHEN** the user turns on `Publish past editions online`
- **THEN** the menu shows the link to `/n/running_on_clouds` and the page loads without signing in

### Requirement: The archive page lists the published editions
The archive page SHALL show the newsletter name, the user's introduction text and the newsletter's published sent editions, newest first, each with number, subject and sent date and a link to the edition. Drafts and hidden editions SHALL NOT be listed. The introduction SHALL be optional, at most 2000 characters, shown as plain text with its paragraphs.

#### Scenario: List
- **WHEN** a newsletter with a public archive has sent editions 1 to 3 and edition 2 is hidden
- **THEN** the page shows the introduction, then editions 3 and 1 with their subjects, dates and links

#### Scenario: Nothing published yet
- **WHEN** the archive is public but no edition is published
- **THEN** the page shows the name, the introduction and a note that no edition is published yet

#### Scenario: Unsafe introduction
- **WHEN** the introduction contains `<script>` or other markup
- **THEN** it is shown as text and no markup from it is rendered

### Requirement: A published edition can be read online
`/n/<handle>/<number>` SHALL show a published edition's content as it was sent, with a link back to the archive page. It SHALL NOT contain the personal unsubscribe link or any recipient's data. A hidden, unsent or unknown edition SHALL return 404.

#### Scenario: Read an edition
- **WHEN** a visitor opens edition 3 from the archive page
- **THEN** the edition's content as sent is shown with a link back to the list, and no unsubscribe link

#### Scenario: Hidden edition
- **WHEN** a visitor requests `/n/running_on_clouds/2` while edition 2 is hidden
- **THEN** the response is 404

### Requirement: Single editions can be published or hidden
While the archive is public, each sent edition on the newsletter page SHALL have a button that reads `Hide` for a published edition and `Publish` for a hidden one, and switches it. Sent editions SHALL be published by default. Publishing or hiding SHALL change only whether the edition appears in the archive. While the archive is not public, the button SHALL NOT be shown.

#### Scenario: Hide
- **WHEN** a user clicks `Hide` on the published edition 2
- **THEN** the button shows `Publish` and edition 2 is no longer in the archive

#### Scenario: Default
- **WHEN** a user with a public archive sends edition 4
- **THEN** edition 4 is in the archive and its button shows `Hide`

#### Scenario: Archive not public
- **WHEN** the archive toggle is off
- **THEN** the past editions on the newsletter page have no `Publish` or `Hide` button

#### Scenario: Other user
- **WHEN** a user tries to publish or hide another user's edition
- **THEN** the response is 404 and nothing changes

### Requirement: A renamed newsletter's old archive links redirect
For 90 days after a rename, requests to the archive under the previous handle SHALL be permanently redirected to the same page under the new handle, while the archive is public.

#### Scenario: Old link
- **WHEN** "Running On Clouds" was renamed to "Cloud Notes" yesterday and a visitor opens `/n/running_on_clouds/3`
- **THEN** they are redirected to `/n/cloud_notes/3`

### Requirement: The archive follows the newsletter's availability
The archive pages SHALL return 404 while the installation offers no newsletters, while the user's account is suspended, or while billing is active and the user's plan doesn't include newsletters. The archive's settings and each edition's published state SHALL be kept, so the archive is back unchanged after an upgrade. Deleting the account SHALL remove the archive.

#### Scenario: Suspended account
- **WHEN** the account of a newsletter with a public archive is suspended
- **THEN** its archive pages return 404

#### Scenario: Plan without newsletters
- **WHEN** a Publisher user with a public archive goes back to Pro
- **THEN** the archive pages return 404, and after upgrading to Publisher again they show the same published editions
