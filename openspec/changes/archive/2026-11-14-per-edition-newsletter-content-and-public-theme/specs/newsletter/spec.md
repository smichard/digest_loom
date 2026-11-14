## MODIFIED Requirements

### Requirement: The free text is optional and saved
The current edition SHALL have a `Primary text` field of up to 5000 characters, shown in the mail as the design's primary text block, by default above the link section. Changes SHALL be saved on the server automatically, so they are kept after a reload and on other devices. An empty primary text SHALL be left out of the mail.

#### Scenario: Edit and reload
- **WHEN** a user writes a primary text, waits for it to be saved and reloads `/newsletter`
- **THEN** the text is shown in the `Primary text` field

#### Scenario: Empty text
- **WHEN** an edition with an empty primary text is previewed
- **THEN** the preview has no primary text block

### Requirement: The newsletter is part of the account export and deletion
The account export SHALL include the newsletter's ID, name, introduction and archive toggle, the design (template, block order, tagline, footer and accent colour), every edition with its subject, primary text, secondary text, header image address, links, sent date and published state, and the recipients with their status and confirmation and unsubscribe times. Deleting an account SHALL delete all of the user's newsletter data, including the editions' header images, queued deliveries that were not sent yet and its public archive.

#### Scenario: Export
- **WHEN** a user with one sent edition that has a header image and a secondary text, and two recipients, downloads their data
- **THEN** the file contains the newsletter's ID, name and archive toggle, the design, the edition with its texts, image address, links and published state, and the two recipients with their status

#### Scenario: Deletion during delivery
- **WHEN** a user deletes their account while an edition is still being delivered
- **THEN** no further messages of that edition are sent

#### Scenario: Archive gone after deletion
- **WHEN** the account of "Running On Clouds" is deleted
- **THEN** its archive returns 404, and nothing of the newsletter remains, including the editions' header images

## ADDED Requirements

### Requirement: The edition has a header image
While the design's `Header image` block is on, the newsletter page SHALL show a `Header Image` section for the current edition, directly below the `Primary text` field, with the recommended size 1200×400 pixels, a preview, and `Upload image`/`Replace` and `Remove` actions. Changes SHALL be saved as soon as they are made, and the image SHALL belong to that edition only. While the block is off the section SHALL NOT be shown and a stored image SHALL be kept.

#### Scenario: Shown with the block
- **WHEN** the `Header image` block is on and the owner opens `/newsletter`
- **THEN** the `Header Image` section is shown below the `Primary text` field

#### Scenario: Hidden without the block
- **WHEN** the `Header image` block is off
- **THEN** the section is not shown, and an image stored on the edition is kept

#### Scenario: Upload
- **WHEN** the owner uploads a 1200×400 JPEG of 300 KB
- **THEN** the section shows its preview and `Preview` shows it as the header image block

#### Scenario: Replace and remove
- **WHEN** the owner replaces the image and then removes it
- **THEN** each change is shown at once and the preview follows

### Requirement: The edition's header image is checked and protected
The upload SHALL be a JPEG, PNG or WebP picture of at most 2 MB and at least 400 pixels wide, checked by content and not by file name, re-encoded without metadata in widths of 400, 800 and 1200 pixels and never enlarged. Anything else SHALL be refused with a message while the current image stays. Only the owner SHALL change the image, and only while the edition is a draft.

#### Scenario: Refused
- **WHEN** the owner uploads a GIF, a 3 MB PNG, a 399-pixel-wide JPEG or a text file named `x.jpg`
- **THEN** it is refused with a message and the current image, if any, stays

#### Scenario: Metadata
- **WHEN** a JPEG with GPS EXIF data is uploaded
- **THEN** none of the stored files contains EXIF data

#### Scenario: Small image
- **WHEN** a 900-pixel-wide image is uploaded
- **THEN** versions of 400 and 800 pixels are stored

#### Scenario: Sent edition
- **WHEN** a request tries to upload or remove the image of a sent edition
- **THEN** it is refused and nothing changes

#### Scenario: Other user
- **WHEN** user B sends a request to change user A's edition image
- **THEN** the response is 404 and nothing changes

### Requirement: The edition has a secondary text
While the design's `Secondary text` block is on, the newsletter page SHALL show a `Secondary text` field for the current edition, below the `Primary text` field and the header image section, holding plain text of up to 2000 characters with line breaks kept. It SHALL be saved automatically like the primary text and shown in the mail as the design's secondary text block. A sent edition's secondary text SHALL NOT be changeable.

#### Scenario: Shown with the block
- **WHEN** the `Secondary text` block is on and the owner opens `/newsletter`
- **THEN** a `Secondary text` field is shown

#### Scenario: Per edition
- **WHEN** edition 5 was sent with the secondary text "See you in two weeks" and the owner opens edition 6
- **THEN** edition 6's secondary text is empty and edition 5 still shows its own

#### Scenario: Saved
- **WHEN** the owner writes a secondary text, waits for it to be saved and reloads
- **THEN** the text is shown

#### Scenario: Too long
- **WHEN** the owner writes 2001 characters
- **THEN** saving is refused with a message naming the 2000-character limit and the stored text is unchanged

#### Scenario: Unsafe input
- **WHEN** the text contains HTML markup
- **THEN** the mail shows it as plain text and renders no markup from it

#### Scenario: Sent edition
- **WHEN** a request tries to change the secondary text of a sent edition
- **THEN** it is refused and nothing changes

### Requirement: The secondary text field exists only with its block
While the design's `Secondary text` block is off, no secondary text field SHALL be shown on the newsletter page or in Settings → Newsletter, the stored text SHALL be kept, and the mail SHALL NOT show it. Switching the block on SHALL show the field again with the kept text.

#### Scenario: Hidden without the block
- **WHEN** the `Secondary text` block is off
- **THEN** no secondary text field is shown on `/newsletter` or in Settings → Newsletter, and the preview omits the text

#### Scenario: Switched back on
- **WHEN** the owner switches the block off, then on again
- **THEN** the field shows the text that was kept
