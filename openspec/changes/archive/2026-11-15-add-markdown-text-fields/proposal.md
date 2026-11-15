# Proposal

## Why

The newsletter's prose fields are plain text: the primary and secondary text, the public page's description, the design's tagline and the footer. A curator who wants a bold word, a link or a short list has to write it as plain text, and the mail shows the asterisks. Markdown is the usual way to write that, and the fields already keep line breaks, so the step is small.

## What Changes

- The five prose fields accept a safe Markdown subset: paragraphs, line breaks, bold, italic, links, bullet and numbered lists, quotes, inline code and headings. Raw HTML is shown as text and images are shown as their alt text, so nothing from a field can inject markup or load a remote picture.
- The Markdown is rendered on the server, in the mail's HTML part, the preview, the edition page and the public archive. The plain-text part of the mail keeps the source text.
- Each of the five fields gets a `Write` and a `Preview` tab, so the owner sees the result before sending. The preview is rendered by a small authenticated endpoint.
- The AI enhancement keeps the Markdown the text already uses instead of stripping it.
- The share menu, the subject and the setup inputs stay plain text.

## Capabilities

### New Capabilities
- `markdown-text`: the safe Markdown subset, its rendering in mail and on the web, the Write/Preview tabs and the preview endpoint.

### Modified Capabilities
- `newsletter`: the primary and secondary text accept Markdown, and the AI enhancement keeps it.
- `newsletter-design`: the tagline and the footer accept Markdown.
- `newsletter-public-page`: the description accepts Markdown and is rendered on the public page.

## Impact

- `composer.json`, `composer.lock`: `league/commonmark` becomes a direct dependency (it is already installed through `laravel/framework`).
- `app/Markdown.php`: the converter, the safe configuration and the mail and web styling.
- `app/Newsletter/NewsletterRenderer.php`, `resources/views/mail/newsletter/*.blade.php`: the HTML part renders the fields; the text part keeps the source.
- `app/Http/Controllers/NewsletterArchiveController.php`, `resources/views/newsletter/archive.blade.php`: the description is rendered in the web context, and its meta description is plain text.
- `app/Http/Controllers/NewsletterController.php`, `routes/web.php`: the preview endpoint.
- `resources/js/Parts/MarkdownField.vue`, `Newsletter.vue`, `NewsletterSettings.vue`, `NewsletterDesign.vue`: the Write/Preview tabs and the five fields.
- `app/Newsletter/NewsletterTextEnhancer.php`: the prompt keeps Markdown.
- Tests: unit tests for the converter, renderer and archive tests, feature tests for the endpoint, and JS tests for the field.
- No database change: the fields keep the source text.
