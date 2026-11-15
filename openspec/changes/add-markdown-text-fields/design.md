# Design

## Context

All prose fields are plain text today. `NewsletterRenderer::paragraphs()` splits on blank lines and the Blade templates print each paragraph with `nl2br(e(...))`; the archive page does the same for the description. No Markdown library is installed. Mail is rendered once, stored as HTML on send, and reused for the public archive, so sent editions never re-render.

## Goals / Non-Goals

**Goals:**
- One server-side Markdown renderer used by mail, preview, edition page and public pages, so all show the same result.
- Safe by construction: owner-written text appears on public pages and in mail to third parties.
- Old plain texts look the same.

**Non-Goals:**
- Share menu texts, the subject and setup inputs.
- A WYSIWYG toolbar or rich editor.
- Images, tables, code blocks or raw HTML.
- Converting Markdown to plain text for the plain-text mail part.

## Decisions

- **Library: `league/commonmark`** with `html_input: escape`, `allow_unsafe_links: false`, and only the core inline/list/heading/quote extensions needed. Image rendering is disabled by a small extension that outputs the source as text. Alternative: `Str::markdown()` from Laravel, which wraps the same library, but a dedicated `App\Markdown` service gives one place for the config and the mail styling.
- **Soft breaks become `<br>`** (`renderer.soft_break`), which keeps plain texts looking as before.
- **Mail needs inline styles.** The renderer takes a context (`mail` or `web`). For `mail` the HTML is post-processed so `p`, `ul`, `ol`, `li`, `h*`, `blockquote` and `a` carry inline styles that match the template (accent colour on links, font size, margins). `web` output carries the page's own classes. Links get `rel="noopener noreferrer nofollow"` and `target="_blank"` on the web.
- **Storage stays the source text.** Columns and limits are unchanged; limits count the source. Sent editions keep their stored HTML; exports include the Markdown source.
- **Plain-text part keeps the source.** Markdown is readable as plain text and the part stays a faithful copy of what the owner wrote.
- **Preview via an endpoint**, `POST newsletter/markdown-preview`, taking the text and a `field` name for the context, returning HTML from the same renderer. The client never renders Markdown itself, so there is no second implementation to drift. The request is authenticated, rate limited and capped at the largest field limit (5000). Alternative considered: a client library such as `marked` plus a sanitiser; rejected for two renderers and a second XSS surface.
- **One Vue part**, `MarkdownField.vue`, wraps a textarea with the `Write` / `Preview` tab switch (`role="tablist"`), the hint and the preview pane; the five fields use it. Existing counters, autosave and `Enhance with AI` stay on the parent.
- **AI enhancement**: the `NewsletterTextEnhancer` instructions gain "keep existing Markdown formatting and use no other".
- **Old text**: no migration. Plain text mostly renders the same. Known difference: lines such as `1. x`, `- x` or `*word*` now become a list or emphasis. This is accepted and recorded in the spec.

## Risks / Trade-offs

- A curator's literal asterisks or underscores (e.g. `snake_case_name`, `5 * 3`) may format unexpectedly; CommonMark intraword underscore rules limit this. The preview makes it visible before sending.
- Mail client differences for lists and headings: inline styles and table-based layout limit this; check in the existing preview and one real client.
- Preview endpoint adds a request per toggle; acceptable, and it only renders on switch to `Preview`.
- New dependency to keep updated.
