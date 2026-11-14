## MODIFIED Requirements

### Requirement: Content blocks can be switched on and off
The design SHALL consist of the blocks `Header image`, `Title`, `Primary text`, `Links`, `Secondary text` and `Footer`. Every block except `Links` SHALL be optional. A block that is off SHALL be left out of the mail, the preview and the plain-text part. By default `Title`, `Primary text`, `Links` and `Footer` SHALL be on, in this order. No label in the application SHALL call the primary text "body text" or the secondary text "closing text".

#### Scenario: Default blocks
- **WHEN** an owner who never changed the design previews an edition
- **THEN** the mail shows the title, the primary text, the links and the footer, in this order, and no header image or secondary text

#### Scenario: Block off
- **WHEN** the owner switches `Title` off and previews
- **THEN** the mail has no title block

#### Scenario: Links stay
- **WHEN** the owner looks for a way to switch `Links` off
- **THEN** none is offered

#### Scenario: Names
- **WHEN** the owner opens the design editor
- **THEN** the block list names `Primary text` and `Secondary text`, and the text `Body text` or `Closing text` appears nowhere on the page

### Requirement: The body text is the edition's text
The `Primary text` block SHALL show the current edition's free text. When it is off, the edition page SHALL still keep the free text but the mail SHALL NOT show it, and the edition page SHALL say so. An empty free text SHALL leave the block out.

#### Scenario: Body off
- **WHEN** the primary text block is off and the edition has a free text
- **THEN** the edition page notes that the primary text is not part of the design and the preview omits it

#### Scenario: Empty body
- **WHEN** the primary text block is on and the free text is empty
- **THEN** the mail has no primary text block

### Requirement: The owner uploads a design header image
The `Header image` block SHALL show the current edition's header image, which the owner uploads on the newsletter page, not in the design editor. The design editor SHALL NOT have a `Header Image` section; the block's row SHALL say that the image is set on the newsletter page. The image SHALL be a JPEG, PNG or WebP picture of at most 2 MB and at least 400 pixels wide, and only the owner SHALL be able to change it. A new edition SHALL start without an image, and a block that is on without an image SHALL leave the mail without that block. The newsletter page's `Header Image` section is specified in `newsletter`.

#### Scenario: Shown with the block
- **WHEN** the `Header image` block is on and the owner opens the newsletter page
- **THEN** the `Header Image` section is shown there, and the design editor has none

#### Scenario: Hidden without the block
- **WHEN** the owner switches the `Header image` block off
- **THEN** the `Header Image` section is not shown on the newsletter page, and a stored image is kept for later

#### Scenario: Upload
- **WHEN** the owner uploads a 1200×400 JPEG of 300 KB to edition 5 and previews it
- **THEN** the preview shows the image as the first block

#### Scenario: Refused
- **WHEN** the owner uploads a GIF, a 3 MB PNG, or a text file named `x.jpg`
- **THEN** it is refused with a message and the current image, if any, stays

#### Scenario: Block on without an image
- **WHEN** the `Header image` block is on and the edition has no image
- **THEN** the mail has no header image block

#### Scenario: Other user
- **WHEN** user B sends a request to change user A's edition header image
- **THEN** the response is 404 and nothing changes

#### Scenario: Public page unaffected
- **WHEN** the owner uploads or removes an edition's header image
- **THEN** the image of the public page is unchanged

#### Scenario: Not in the design editor
- **WHEN** the owner opens the design editor with the `Header image` block on
- **THEN** no upload, preview or `Remove` is offered there and the block's row says the image is set on the newsletter page

#### Scenario: Next edition starts empty
- **WHEN** edition 5 with an image was sent and the owner opens edition 6
- **THEN** edition 6 has no header image

### Requirement: Sent editions keep their header image
An edition that was sent SHALL keep showing the header image it was sent with, in the mail and in the public archive, after the owner replaces or removes the image of a later edition or changes the design.

#### Scenario: Replaced later
- **WHEN** edition 2 was sent with image A and the owner uploads image B to edition 3
- **THEN** edition 2 in the archive still shows image A and edition 3 shows image B

#### Scenario: Design changed
- **WHEN** the owner switches the `Header image` block off after edition 2 was sent with an image
- **THEN** edition 2 in the archive still shows its image

### Requirement: Closing text and newsletter footer
The design editor SHALL offer an optional newsletter footer of up to 2000 plain-text characters with line breaks kept, shown in its block when that is on and the text is not empty. The footer SHALL be specific to this newsletter and distinct from the Digest Loom brand footer, and SHALL appear above the unsubscribe link, which stays above the brand footer. The design editor SHALL NOT offer a text field for the secondary text: it is written per edition on the newsletter page (see `newsletter`), and the block's row SHALL say so. The secondary text SHALL be shown in its block when that is on and the text is not empty.

#### Scenario: Both set
- **WHEN** the owner writes a footer, switches the `Secondary text` and `Footer` blocks on, writes a secondary text on the newsletter page and previews
- **THEN** the mail shows both in the chosen order, then the unsubscribe link, then the brand footer

#### Scenario: Empty text
- **WHEN** a block is on but its text is empty
- **THEN** the mail has no such block

#### Scenario: Too long
- **WHEN** the owner saves a footer of 2001 characters
- **THEN** it is refused with a message naming the 2000-character limit and nothing changes

#### Scenario: No secondary text field in the design
- **WHEN** the owner opens the design editor with the `Secondary text` block on
- **THEN** the block's row has no text field and says the text is written on the newsletter page

#### Scenario: Unsafe input
- **WHEN** a footer or secondary text contains HTML markup
- **THEN** it is shown as plain text and no markup from it is rendered

### Requirement: The design is saved and applies to new and draft editions
Design changes SHALL be saved with an explicit save action that reports success or a message, and SHALL apply to the current edition's preview and to every edition sent afterwards. Sent editions SHALL NOT change. A saved design SHALL NOT contain a header image or a secondary text, which belong to the edition.

#### Scenario: Draft follows design
- **WHEN** the owner changes the template while edition 5 is a draft
- **THEN** the preview and the sent mail of edition 5 use the new design

#### Scenario: Sent editions
- **WHEN** the owner changes the template after edition 4 was sent
- **THEN** edition 4 is shown as it was sent

#### Scenario: Edition content untouched
- **WHEN** the owner saves the design while edition 5 has a header image and a secondary text
- **THEN** both are unchanged

## ADDED Requirements

### Requirement: Existing header image and closing text move to the current edition
When this change is deployed, a newsletter's design header image SHALL become the header image of its current draft edition and its design closing text SHALL become that edition's secondary text. Afterwards the design SHALL hold neither. Sent editions SHALL stay as they were sent.

#### Scenario: Moved
- **WHEN** a newsletter had a design image and the closing text "Thanks for reading" and edition 7 was its draft
- **THEN** edition 7 has that image and the secondary text "Thanks for reading", and the design editor shows neither

#### Scenario: Sent edition unchanged
- **WHEN** edition 6 was sent before the deployment with that image and closing text
- **THEN** its stored mail and archive page look as they did

#### Scenario: Nothing to move
- **WHEN** a newsletter had no design image and no closing text
- **THEN** its draft edition has no image and an empty secondary text
