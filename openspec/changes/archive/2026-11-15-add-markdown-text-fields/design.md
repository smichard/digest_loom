# Design

## Context

The five prose fields are stored as plain text and rendered in three places:

- `NewsletterRenderer` splits each field into paragraphs on blank lines and the mail views print them with `nl2br(e($paragraph))`, so line breaks are kept and everything else is escaped.
- The public archive prints the newsletter's description the same way, and cuts a plain-text version for the meta description.
- The edition page shows the stored HTML of a sent edition, so it needs no change.

The mail's HTML uses a table layout with inline styles only, because mail clients ignore `<style>`; the public pages use the app's Tailwind classes.

## Goals / Non-Goals

**Goals:**
- One safe Markdown subset, rendered the same way everywhere.
- No raw HTML, no images and no unsafe links from a field.
- A preview per field, so the owner sees the result before sending.
- Sent editions keep the HTML they were sent with.

**Non-Goals:**
- No Markdown in the share menu, the subject, the newsletter title or the setup inputs.
- No Markdown extensions beyond CommonMark (no tables, footnotes or task lists).
- No client-side Markdown rendering: the preview comes from the server, so it matches the mail.

## Decisions

- **`league/commonmark` with `html_input: 'escape'` and `allow_unsafe_links: false`.** Raw HTML is shown as text rather than dropped, so a curator who types `<b>` sees it, and `javascript:` and `data:` links are refused. Alternative: `html_input: 'strip'`; rejected, because it silently loses text.
- **Images become their alt text.** A custom renderer for the `Image` node prints the alt text, so a field can't load a remote picture in a mail or on the public page. Alternative: leave images out entirely; rejected, because the alt text is what the author meant to say.
- **Soft breaks become `<br>`.** The fields already keep line breaks, and a single newline in Markdown would otherwise join two lines.
- **Links get `rel="noopener noreferrer"` and `target="_blank"`.** The public page and the mail both open the original article in a new tab, as the rest of the app does.
- **Two contexts, one converter.** `Markdown::mail()` adds inline styles to the rendered tags, `Markdown::web()` adds the app's Tailwind classes. Both run the same converter, so the content is identical. Alternative: one context with `<style>`; rejected, because mail clients ignore it.
- **The plain-text part keeps the source.** A reader of the text part sees the Markdown syntax, which is readable, and the text part stays a faithful copy of what the owner wrote. Alternative: strip the syntax; rejected, because it would need a second renderer and could lose text.
- **The preview endpoint renders one field.** `POST /newsletter/markdown-preview` takes the text and the field name, maps the field to its context (mail for the four mail fields, web for the description) and returns the HTML. It is authenticated, throttled like the other writes and capped at 5000 characters, the largest field. Alternative: render in the browser; rejected, because a second implementation would drift from the mail.
- **`MarkdownField.vue` keeps the textarea.** The `Write` tab is the existing textarea with its autosave, counter and Enhance button; the `Preview` tab fetches the rendered HTML when it is opened. The tabs are a `tablist` with arrow-key support, and the preview is a `tabpanel` with `aria-live` off, so a screen reader reads it on request.

## Risks / Trade-offs

- [A field could break the mail's table layout] → the rendered HTML is limited to inline and block elements with inline styles, and the mail's cell wraps it; the renderer tests cover a list, a quote and a heading.
- [The preview endpoint could be used to probe the renderer] → it only renders the caller's own text, is throttled and capped, and returns HTML that the same converter produces for the mail.
- [Existing plain-text fields change meaning] → plain text is valid Markdown, so a field without syntax renders as before; the renderer tests keep a plain paragraph unchanged.
- [The meta description could show Markdown syntax] → the archive renders the description to HTML and strips the tags for the meta tag, so `**bold**` becomes `bold`.
