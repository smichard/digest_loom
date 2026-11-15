# markdown-text Specification

## Purpose
Lets a newsletter owner write the prose fields in a safe Markdown subset, rendered on the server for the mail, the preview, the edition page and the public archive, with a Write and a Preview tab per field.

## Requirements

### Requirement: The prose fields accept Markdown
The newsletter's primary text, its secondary text, the public page's description, the design's tagline and the design's footer SHALL accept a Markdown subset: paragraphs, line breaks, bold, italic, links, bullet and numbered lists, quotes, inline code and headings. Raw HTML SHALL be shown as text and images SHALL be shown as their alt text, so a field can inject no markup and load no remote picture. The stored value SHALL be the text the owner wrote.

#### Scenario: Formatting
- **WHEN** the owner writes `A **bold** word and a [link](https://example.com)` in the primary text
- **THEN** the mail shows a bold word and a link to `https://example.com`

#### Scenario: List and quote
- **WHEN** the owner writes a bullet list and a quote in the footer
- **THEN** the mail shows a list and a quote, not the asterisks and the `>` marks

#### Scenario: Raw HTML
- **WHEN** the owner writes `<script>alert(1)</script>` in the secondary text
- **THEN** the mail shows the text as written and runs no script

#### Scenario: Image
- **WHEN** the owner writes `![A chart](https://example.com/chart.png)` in the tagline
- **THEN** the mail shows "A chart" as text and loads no picture

#### Scenario: Plain text stays plain
- **WHEN** the owner writes a paragraph without any Markdown syntax
- **THEN** it is shown as before, with its line breaks kept

### Requirement: Markdown is rendered safely
The renderer SHALL refuse links whose scheme is not `http`, `https` or `mailto`, and SHALL give every link `rel="noopener noreferrer"` and `target="_blank"`. It SHALL escape everything else it prints.

#### Scenario: Unsafe link
- **WHEN** the owner writes `[click](javascript:alert(1))`
- **THEN** the mail shows the link text and no `javascript:` address

#### Scenario: Link attributes
- **WHEN** the owner writes a link to an article
- **THEN** the rendered link opens in a new tab and carries `rel="noopener noreferrer"`

### Requirement: Markdown is rendered in mail and on the web
The mail's HTML part SHALL carry the rendered Markdown with inline styles, because mail clients ignore style sheets. The public page SHALL carry the same content with the application's classes. The mail's plain-text part SHALL keep the source text. A sent edition SHALL keep the HTML it was sent with.

#### Scenario: Mail
- **WHEN** an edition with a bold word is previewed
- **THEN** the HTML part has a `strong` element with an inline style

#### Scenario: Public page
- **WHEN** the description has a bold word and the public page is opened
- **THEN** the page shows a `strong` element with the application's classes

#### Scenario: Plain-text part
- **WHEN** the primary text is `A **bold** word`
- **THEN** the plain-text part of the mail shows `A **bold** word`

#### Scenario: Sent edition
- **WHEN** an edition was sent before this change and its page is opened
- **THEN** it shows the HTML it was sent with

### Requirement: Each prose field has a Write and a Preview tab
Each of the five fields SHALL show a `Write` and a `Preview` tab above it, `Write` by default, with a short hint naming the supported Markdown. The `Preview` tab SHALL show the field rendered as the mail or the page will show it, and SHALL say so when the field is empty. The tabs SHALL be reachable and switchable with the keyboard, and the preview SHALL be announced as a tab panel.

#### Scenario: Preview
- **WHEN** the owner writes a bold word and opens the `Preview` tab
- **THEN** the tab shows the word in bold

#### Scenario: Empty
- **WHEN** the field is empty and the owner opens `Preview`
- **THEN** the tab says there is nothing to preview yet

#### Scenario: Keyboard
- **WHEN** the owner focuses the `Write` tab and presses the right arrow key
- **THEN** the `Preview` tab is selected and its panel is shown

#### Scenario: Editing
- **WHEN** the owner edits the text and saves
- **THEN** the text is saved as before, and the preview shows the new text the next time it is opened

### Requirement: The preview endpoint renders one field
`POST /newsletter/markdown-preview` SHALL take the text and the field name, render the text in that field's context (the mail for the four mail fields, the web for the description) and return the HTML. It SHALL require a signed-in user, SHALL be throttled like the other writes and SHALL refuse a text longer than 5000 characters.

#### Scenario: Rendered output
- **WHEN** a signed-in owner posts a bold word for the primary text
- **THEN** the answer holds the rendered HTML with the mail's inline styles

#### Scenario: Guest
- **WHEN** a request without a session posts to the endpoint
- **THEN** it is refused and nothing is rendered

#### Scenario: Too long
- **WHEN** the text is longer than 5000 characters
- **THEN** the request is refused with a message naming the limit

### Requirement: Fields that stay plain
The share menu's texts, the edition's subject, the newsletter's title and the setup inputs SHALL stay plain text and SHALL NOT offer the Write and Preview tabs.

#### Scenario: Subject
- **WHEN** the owner opens the newsletter page
- **THEN** the subject field has no tabs and shows its text as written
