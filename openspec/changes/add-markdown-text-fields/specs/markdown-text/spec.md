## ADDED Requirements

### Requirement: Prose fields accept Markdown
These fields SHALL accept Markdown: the primary text and the secondary text of an edition, the newsletter's description in the Newsletter settings menu, and the tagline and the footer in the newsletter design editor. No other field SHALL render Markdown. In particular the Share menu texts, the edition subject and setup inputs (newsletter name, author name, LinkedIn link, recipient addresses, URLs) SHALL stay plain text.

#### Scenario: Prose field
- **WHEN** the owner writes `**Hello** and [read more](https://example.com)` in the primary text and previews the mail
- **THEN** the mail shows "Hello" in bold and "read more" as a link to `https://example.com`

#### Scenario: Setup field
- **WHEN** the owner writes `**My Letter**` as the newsletter name
- **THEN** the name is shown with the asterisks, as text

#### Scenario: Share menu
- **WHEN** a share-list text contains `**bold**`
- **THEN** it is shown and shared exactly as written

### Requirement: A fixed, safe Markdown subset
Markdown SHALL support paragraphs, `**bold**`, `*italic*`, links, bullet lists, numbered lists, headings, block quotes and line breaks. A single line break inside a paragraph SHALL be kept as a line break. Raw HTML SHALL be shown as text, images SHALL NOT be rendered (their source is shown as text), and links SHALL be limited to `http`, `https` and `mailto`. Output SHALL load no remote resources.

#### Scenario: Line breaks kept
- **WHEN** a text has two lines without a blank line between them
- **THEN** the output shows them on two lines of one paragraph

#### Scenario: Raw HTML
- **WHEN** a text contains `<script>alert(1)</script>` or `<b>x</b>`
- **THEN** it is shown as text and no markup from it is rendered

#### Scenario: Unsafe link
- **WHEN** a text contains `[click](javascript:alert(1))`
- **THEN** the output has no link and shows the text as written

#### Scenario: Image
- **WHEN** a text contains `![logo](https://example.com/a.png)`
- **THEN** no image is rendered and no request to `example.com` is made

#### Scenario: Links open safely
- **WHEN** a link is rendered on a public page
- **THEN** it carries `rel="noopener noreferrer nofollow"`

### Requirement: Existing plain texts keep their look
A text saved before this change SHALL be stored unchanged. A text without Markdown syntax SHALL render as it did as plain text: paragraphs separated by blank lines, single line breaks kept.

#### Scenario: Old text
- **WHEN** an edition has the text "Hi all\nHere is the week\n\nBye" saved before this change
- **THEN** the preview shows two paragraphs, the first on two lines

#### Scenario: Stray syntax characters
- **WHEN** an old text contains a line starting with `1.` or `- ` or a word between asterisks
- **THEN** it is rendered as Markdown (a list, or emphasis) and the stored text is unchanged

### Requirement: Fields offer a preview
Each Markdown field SHALL stay a plain text area and SHALL have a `Write` / `Preview` switch. `Preview` SHALL show the field's current content as it will be rendered, using the same rules as the mail and the public page, without saving. The switch SHALL be operable by keyboard and its state announced to assistive technology. A short hint SHALL say that Markdown is supported.

#### Scenario: Preview
- **WHEN** the owner types `- one\n- two` and selects `Preview`
- **THEN** a bullet list with two items is shown, and selecting `Write` shows the typed text again

#### Scenario: Preview does not save
- **WHEN** the owner selects `Preview` on a field with unsaved changes and leaves the page
- **THEN** the behaviour is the same as without selecting `Preview`

#### Scenario: Empty field
- **WHEN** the field is empty and the owner selects `Preview`
- **THEN** the preview says there is nothing to show

### Requirement: Limits count the source
The character limits of the fields SHALL count the Markdown as typed, not the rendered text.

#### Scenario: Counted as typed
- **WHEN** the owner writes 2000 characters of Markdown in the secondary text, of which 40 are syntax
- **THEN** it is accepted and 2001 characters are refused
