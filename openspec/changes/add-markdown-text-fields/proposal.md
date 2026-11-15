# Proposal

## Why

The free-text fields of the newsletter are plain text: a curator cannot bold a word, add a link inside a sentence or write a list. Mails and the public page therefore look flat, and the only way to structure a text is blank lines. Fields that are written as prose should accept Markdown; fields that only configure the account should not.

## What Changes

- Add one shared Markdown behaviour for prose fields: a safe subset (paragraphs, bold, italic, links, bullet and numbered lists, headings, block quotes, line breaks), with raw HTML and images not rendered.
- Newsletter menu: `Primary text` and `Secondary text` of an edition accept Markdown. They are rendered in the HTML mail, the preview, the edition page and the public archive.
- Newsletter settings menu: the description (introduction) of the public page and, in the design editor, the tagline and the footer accept Markdown.
- Each of these fields gets a `Write` / `Preview` switch so the owner sees the rendered result without leaving the field.
- `Enhance with AI` keeps the Markdown of the primary text instead of flattening it.
- Existing texts keep their look: a text without Markdown syntax renders as before, with its line breaks kept.
- Not changed: the Share menu (its texts go to networks that do not render Markdown), the newsletter subject, and setup-only inputs such as name, author name, LinkedIn link, recipient addresses and URLs.
- The plain-text part of the mail carries the Markdown source as written.

## Capabilities

### New Capabilities
- `markdown-text`: which prose fields accept Markdown, the supported subset, how unsafe input is handled, and the `Write` / `Preview` switch.

### Modified Capabilities
- `newsletter`: primary and secondary text are Markdown; AI enhancement keeps Markdown; plain-text part.
- `newsletter-design`: tagline and footer are Markdown instead of plain text.
- `newsletter-public-page`: the description is Markdown instead of plain text.

## Impact

- A CommonMark library as a new PHP dependency (`league/commonmark`), configured to escape raw HTML and block unsafe link schemes.
- `NewsletterRenderer` (paragraph handling for primary text, tagline, footer), the mail Blade templates (`title`, `body`, `closing`, `footer`), `newsletter/archive.blade.php`, `NewsletterTextEnhancer` prompt.
- Vue: `Pages/Newsletter.vue`, `Parts/NewsletterSettings.vue`, `Parts/NewsletterDesign.vue`, plus one shared editor part with the preview switch and a preview endpoint.
- Sent editions are stored as HTML and do not change.
