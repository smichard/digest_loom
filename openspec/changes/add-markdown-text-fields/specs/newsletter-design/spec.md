## MODIFIED Requirements

### Requirement: The title block shows the newsletter name
The `Title` block SHALL show the newsletter's name as the heading, in the accent colour, and below it an optional tagline of up to 2000 characters set in the design editor. The tagline SHALL be Markdown (see `markdown-text`); the name stays plain text.

#### Scenario: Title and tagline
- **WHEN** the newsletter "Running On Clouds" has the tagline "Cloud news, weekly" and the title block is on
- **THEN** the edition shows "Running On Clouds" as heading and the tagline below it

#### Scenario: Markdown tagline
- **WHEN** the tagline is `Cloud news, **weekly**`
- **THEN** the edition shows "weekly" in bold

#### Scenario: Unsafe input
- **WHEN** the tagline contains `<script>` or HTML markup
- **THEN** it is shown as plain text and no markup from it is rendered

### Requirement: Closing text and newsletter footer
The design editor SHALL offer an optional newsletter footer of up to 2000 characters of Markdown (see `markdown-text`), shown in its block when that is on and the text is not empty. The footer SHALL be specific to this newsletter and distinct from the Digest Loom brand footer, and SHALL appear above the unsubscribe link, which stays above the brand footer. The design editor SHALL NOT offer a text field for the secondary text: it is written per edition on the newsletter page (see `newsletter`), and the block's row SHALL say so. The secondary text SHALL be shown in its block when that is on and the text is not empty.

#### Scenario: Both set
- **WHEN** the owner writes a footer, switches the `Secondary text` and `Footer` blocks on, writes a secondary text on the newsletter page and previews
- **THEN** the mail shows both in the chosen order, then the unsubscribe link, then the brand footer

#### Scenario: Empty text
- **WHEN** a block is on but its text is empty
- **THEN** the mail has no such block

#### Scenario: Too long
- **WHEN** the owner saves a footer of 2001 characters
- **THEN** it is refused with a message naming the 2000-character limit and nothing changes

#### Scenario: Markdown footer
- **WHEN** the footer is `[Imprint](https://example.com/imprint) · Berlin`
- **THEN** the mail shows "Imprint" as a link followed by "· Berlin"

#### Scenario: No secondary text field in the design
- **WHEN** the owner opens the design editor with the `Secondary text` block on
- **THEN** the block's row has no text field and says the text is written on the newsletter page

#### Scenario: Unsafe input
- **WHEN** a footer or secondary text contains HTML markup
- **THEN** it is shown as plain text and no markup from it is rendered
