## MODIFIED Requirements

### Requirement: The free text is optional and saved
The current edition SHALL have a `Primary text` field of up to 5000 characters of Markdown (see `markdown-text`), shown in the mail as the design's primary text block, by default above the link section. Changes SHALL be saved on the server automatically, so they are kept after a reload and on other devices. The stored value SHALL be the Markdown as typed. An empty primary text SHALL be left out of the mail.

#### Scenario: Edit and reload
- **WHEN** a user writes a primary text, waits for it to be saved and reloads `/newsletter`
- **THEN** the text is shown in the `Primary text` field

#### Scenario: Empty text
- **WHEN** an edition with an empty primary text is previewed
- **THEN** the preview has no primary text block

#### Scenario: Markdown in the mail
- **WHEN** the primary text is `## News\n\n- one\n- two` and the edition is previewed or sent
- **THEN** the mail shows a heading "News" and a list with two items

### Requirement: The free text can be enhanced with AI
Below the free text field an `Enhance with AI` button SHALL send the text and the titles of the edition's links to the user's AI provider, with built-in instructions to improve clarity and flow, keep the language, facts and meaning, keep existing Markdown formatting, and add no links. The answer SHALL replace the field's content and be saved. `Undo` SHALL restore the previous text until the text is edited again. Each use SHALL count as one AI generation.

#### Scenario: Enhance
- **WHEN** a user writes "hi all here are the links of the week" and clicks `Enhance with AI`
- **THEN** the field shows the provider's improved text, it is saved, and one AI generation is counted

#### Scenario: Undo
- **WHEN** the user clicks `Undo` right after enhancing
- **THEN** the field shows "hi all here are the links of the week" again and that text is saved

#### Scenario: Empty text
- **WHEN** the free text field is empty
- **THEN** `Enhance with AI` is disabled

#### Scenario: Provider fails or limit reached
- **WHEN** the AI provider is not set up, fails, or the daily generation limit is used up
- **THEN** the free text is unchanged and the reason is shown next to the button, as in the share list

#### Scenario: Markdown kept
- **WHEN** the text contains `**Big news**` and a bullet list and the user clicks `Enhance with AI`
- **THEN** the built-in instructions tell the provider to keep Markdown formatting

### Requirement: The edition has a secondary text
While the design's `Secondary text` block is on, the newsletter page SHALL show a `Secondary text` field for the current edition, below the `Primary text` field and the header image section, holding Markdown (see `markdown-text`) of up to 2000 characters. It SHALL be saved automatically like the primary text and shown in the mail as the design's secondary text block. A sent edition's secondary text SHALL NOT be changeable.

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

#### Scenario: Markdown
- **WHEN** the secondary text is `See you *soon*`
- **THEN** the mail shows "soon" in italics

#### Scenario: Unsafe input
- **WHEN** the text contains HTML markup
- **THEN** the mail shows it as plain text and renders no markup from it

#### Scenario: Sent edition
- **WHEN** a request tries to change the secondary text of a sent edition
- **THEN** it is refused and nothing changes

## ADDED Requirements

### Requirement: Plain-text part carries the Markdown source
The plain-text part of an edition mail SHALL show the primary text, secondary text, tagline and footer as typed, without converting or stripping the Markdown syntax.

#### Scenario: Plain-text mail client
- **WHEN** the primary text is `Read **this** [link](https://example.com)` and the plain-text part is read
- **THEN** it shows `Read **this** [link](https://example.com)`
