# newsletter-archive Specification

## Purpose
Lets a curator publish their newsletter's sent editions on a public page under an address with the newsletter's ID and name, so readers without a subscription can browse and read them.

## Requirements

### Requirement: The archive is published only when the user turns it on
The Newsletter settings menu SHALL have a `Publish past editions online` toggle, off by default. While it is off, or while the newsletter has no name, the archive pages SHALL return 404. While it is on, the menu SHALL show the archive's link `<APP_URL>/newsletter/<id>/<name>`, where `<id>` is the newsletter's ID and `<name>` its name in URL form. Turning it off SHALL keep every edition's published state.

#### Scenario: Off by default
- **WHEN** a user named their newsletter "Running On Clouds", which has the ID `k3x9m2q7wz4a`, and never turned on the toggle
- **THEN** `/newsletter/k3x9m2q7wz4a/running-on-clouds` returns 404

#### Scenario: Turned on
- **WHEN** the user turns on `Publish past editions online`
- **THEN** the menu shows the link to `/newsletter/k3x9m2q7wz4a/running-on-clouds` and the page loads without signing in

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
`/newsletter/<id>/<name>/<number>` SHALL show a published edition's content as it was sent, with a link back to the archive page. It SHALL NOT contain the personal unsubscribe link or any recipient's data. A hidden, unsent or unknown edition SHALL return 404.

#### Scenario: Read an edition
- **WHEN** a visitor opens edition 3 from the archive page
- **THEN** the edition's content as sent is shown with a link back to the list, and no unsubscribe link

#### Scenario: Hidden edition
- **WHEN** a visitor requests `/newsletter/k3x9m2q7wz4a/running-on-clouds/2` while edition 2 is hidden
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

### Requirement: The archive follows the newsletter's availability
The archive pages SHALL return 404 while the installation offers no newsletters, while the user's account is suspended, or while billing is active and the user's plan doesn't include newsletters. The archive's settings and each edition's published state SHALL be kept, so the archive is back unchanged after an upgrade. Deleting the account SHALL remove the archive.

#### Scenario: Suspended account
- **WHEN** the account of a newsletter with a public archive is suspended
- **THEN** its archive pages return 404

#### Scenario: Plan without newsletters
- **WHEN** a Publisher user with a public archive goes back to Pro
- **THEN** the archive pages return 404, and after upgrading to Publisher again they show the same published editions

### Requirement: The archive is found by the newsletter's ID
Archive pages SHALL be looked up by `<id>` alone, so newsletters with the same name never share a page. A request with an unknown ID SHALL return 404. The old `/n/<handle>` paths SHALL return 404.

#### Scenario: Same name
- **WHEN** two newsletters are named "Weekly Links" and both archives are public
- **THEN** each archive page shows only its own editions, under its own ID

#### Scenario: Unknown ID
- **WHEN** a visitor requests `/newsletter/aaaaaaaaaaaa/anything`
- **THEN** the response is 404

#### Scenario: Old handle path
- **WHEN** a visitor requests `/n/running_on_clouds`
- **THEN** the response is 404

### Requirement: The name in the archive address is decorative
`<name>` SHALL be the newsletter's current name lower-cased, with letters reduced to a-z and every run of other characters turned into one hyphen, or `newsletter` when nothing is left. A request with another name, or none, SHALL be redirected permanently to the same page with the current name, while the archive is public. An edition address keeps its number in the redirect.

#### Scenario: Renamed newsletter
- **WHEN** "Running On Clouds" was renamed to "Cloud Notes" and a visitor opens `/newsletter/k3x9m2q7wz4a/running-on-clouds/3`
- **THEN** they are redirected permanently to `/newsletter/k3x9m2q7wz4a/cloud-notes/3`

#### Scenario: Missing name
- **WHEN** a visitor opens `/newsletter/k3x9m2q7wz4a`
- **THEN** they are redirected permanently to `/newsletter/k3x9m2q7wz4a/cloud-notes`

#### Scenario: Name without letters
- **WHEN** a newsletter is named "!!!" and a visitor opens its archive
- **THEN** the address ends in `/newsletter`, as in `/newsletter/k3x9m2q7wz4a/newsletter`

#### Scenario: Not public
- **WHEN** the archive is off and a visitor requests it with an outdated name
- **THEN** the response is 404, not a redirect
