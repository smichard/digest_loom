# newsletter-design Specification

## Purpose
Lets a newsletter owner choose one of three predefined templates and customize which content blocks an edition contains and in which order, so every edition mail has the owner's look.

## Requirements

### Requirement: Three predefined templates
The Newsletter settings menu SHALL offer exactly three templates, each shown as a small icon with a visible name and chosen like radio buttons: `List` (links as a list), `Cards` (links as one column of cards with pictures) and `Two-column cards` (links as cards with pictures in two columns). Exactly one SHALL be chosen. `List` SHALL be used until the owner chooses another. Choosing a template SHALL change only how links are shown.

#### Scenario: Default
- **WHEN** a newsletter owner who never chose a template opens the design editor
- **THEN** `List` is chosen and the three icons are shown with their names

#### Scenario: Choose
- **WHEN** the owner chooses `Two-column cards` and previews an edition with four links that have pictures
- **THEN** the preview shows the links as cards with pictures, two per row

#### Scenario: Odd number of links
- **WHEN** an edition with three links is rendered with `Two-column cards`
- **THEN** the third card sits alone in the left half of the last row

#### Scenario: Keyboard
- **WHEN** the owner moves between the three templates with the arrow keys
- **THEN** the focused template is chosen and announced by its name

### Requirement: The template options keep their size
The template options SHALL keep their size and sit on one line, and SHALL wrap onto further lines on a narrow screen instead of shrinking.

#### Scenario: One line
- **WHEN** the owner opens the design editor on a wide screen
- **THEN** the three options sit on one line at their full size

#### Scenario: Narrow screen
- **WHEN** the owner opens the design editor on a 360 pixel wide screen
- **THEN** the options wrap onto further lines at the same size instead of shrinking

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

### Requirement: Content blocks can be rearranged
The design editor SHALL list the blocks that are on and let the owner reorder them by dragging with a pointer or a finger, and with the keyboard, as the link section does. The order SHALL be saved with the design and SHALL be the order of the mail, the preview and the plain-text part. Blocks that are off SHALL be listed apart and can be switched on, which puts them last.

#### Scenario: Drag
- **WHEN** the owner drags `Links` above `Body text`
- **THEN** the list shows the links before the body text, and after `Save design` the preview does too

#### Scenario: Keyboard
- **WHEN** the owner focuses a block's handle and moves it down with the keyboard
- **THEN** the block moves one place down and the move is announced

#### Scenario: Reload
- **WHEN** the owner reorders the blocks, saves the design and reloads the menu
- **THEN** the new order is shown

#### Scenario: Switch on
- **WHEN** the owner switches `Closing text` on
- **THEN** it appears last in the list and in the mail

### Requirement: The title block shows the newsletter name
The `Title` block SHALL show the newsletter's name as the heading, in the accent colour, and below it an optional tagline of up to 2000 characters set in the design editor, in the Markdown subset of `markdown-text`.

#### Scenario: Title and tagline
- **WHEN** the newsletter "Running On Clouds" has the tagline "Cloud news, weekly" and the title block is on
- **THEN** the edition shows "Running On Clouds" as heading and the tagline below it

#### Scenario: Markdown tagline
- **WHEN** the tagline is `Cloud news, **weekly**`
- **THEN** the edition shows "weekly" in bold

#### Scenario: Unsafe input
- **WHEN** the tagline contains `<script>` or HTML markup
- **THEN** it is shown as text and no markup from it is rendered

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

### Requirement: The design header image is stored safely and separately
The design header image SHALL be checked by content, not file name, re-encoded without metadata and stored in widths of 400, 800 and 1200 pixels, never enlarged. It SHALL be separate from the public page's header image.

#### Scenario: Metadata
- **WHEN** a JPEG with GPS EXIF data is uploaded
- **THEN** none of the stored files contains EXIF data

#### Scenario: Small image
- **WHEN** a 900-pixel-wide image is uploaded
- **THEN** versions of 400 and 800 pixels are stored

### Requirement: Sent editions keep their header image
An edition that was sent SHALL keep showing the header image it was sent with, in the mail and in the public archive, after the owner replaces or removes the image of a later edition or changes the design.

#### Scenario: Replaced later
- **WHEN** edition 2 was sent with image A and the owner uploads image B to edition 3
- **THEN** edition 2 in the archive still shows image A and edition 3 shows image B

#### Scenario: Design changed
- **WHEN** the owner switches the `Header image` block off after edition 2 was sent with an image
- **THEN** edition 2 in the archive still shows its image

### Requirement: Closing text and newsletter footer
The design editor SHALL offer an optional newsletter footer of up to 2000 characters in the Markdown subset of `markdown-text`, shown in its block when that is on and the text is not empty. The footer SHALL be specific to this newsletter and distinct from the Digest Loom brand footer, and SHALL appear above the unsubscribe link, which stays above the brand footer. The design editor SHALL NOT offer a text field for the secondary text: it is written per edition on the newsletter page (see `newsletter`), and the block's row SHALL say so. The secondary text SHALL be shown in its block when that is on and the text is not empty.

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
- **THEN** it is shown as text and no markup from it is rendered

### Requirement: The accent colour stays
The design editor SHALL keep one accent colour, in the form `#rrggbb`, used for the title, link accents and buttons of the chosen template. The default SHALL be the colour of the built-in default template. A value in another form SHALL be refused.

#### Scenario: Colour
- **WHEN** the owner picks `#cc3300` and previews
- **THEN** the title and link accents use that colour

#### Scenario: Invalid colour
- **WHEN** a request saves the colour `red`
- **THEN** it is refused and the colour is unchanged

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

### Requirement: Existing templates are migrated
When this change is deployed, each newsletter's design SHALL be taken from the user's first template: `Cards` layout becomes `Cards`, any other `List`; the accent colour is kept; the footer text becomes the footer; the header text becomes the tagline. The `Title`, `Body text`, `Links` and `Footer` blocks SHALL be on in that order. Users without a template get the defaults. Other templates SHALL be removed, and sent editions SHALL stay as they were sent.

#### Scenario: Migrated
- **WHEN** a user's first template had layout `Cards`, accent `#cc3300`, header "Hello" and footer "Imprint"
- **THEN** their design is `Cards` with accent `#cc3300`, tagline "Hello" and footer "Imprint"

#### Scenario: No template
- **WHEN** a user never saved a template
- **THEN** their design is `List` with the default blocks and colour

#### Scenario: Old editions
- **WHEN** an edition was sent before the migration
- **THEN** its stored mail and its archive page look as they did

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
