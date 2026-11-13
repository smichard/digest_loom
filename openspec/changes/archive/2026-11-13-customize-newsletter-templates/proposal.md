# Proposal

## Why

Newsletter templates today are four free-form records (name, header text, footer text, accent colour, List or Cards) that the user picks per edition. They cannot show a header image, cannot be rearranged, and offer only one card style. Users want a ready-made look they can pick at a glance and then shape: choose what the newsletter contains and in which order.

## What Changes

- Replace the user-made templates with **three predefined templates** the user picks by small icons: `List`, `Cards` (one column, with pictures, as today) and `Two-column cards`. They differ only in how links are shown.
- Add a **design editor** in the Newsletter settings menu to customize the chosen template: the content blocks (header image, newsletter title, body text, links, closing text, footer) can be switched on or off and rearranged with the same drag, touch and keyboard sorting the link section uses. The accent colour stays.
- Add a **`Header Image`** upload (JPEG, PNG or WebP, at most 2 MB) to the design editor, directly above the block list that holds the links. It is shown only while the header image block is on. It is a separate image from the public page's header image.
- Add an optional **closing text** and an optional **newsletter footer**, specific to the newsletter and shown above the unsubscribe link and the Digest Loom brand footer. The title block can carry an optional tagline (the old template header text moves here).
- Edition mails, previews and the plain-text part follow the chosen template and block order. The body text is the edition's existing free text.
- The edition page loses its `Template` select: one design applies to every new edition. Sent editions stay frozen.
- **BREAKING**: the "up to four named templates" feature, its endpoints and the per-edition template choice are removed. Existing templates are migrated: the first one (the one used by default) becomes the design; others are dropped.

## Capabilities

### New Capabilities
- `newsletter-design`: the three predefined templates, the block editor, the design's header image, closing text, footer and tagline, and how they render in mail and preview.

### Modified Capabilities
- `newsletter`: the current edition no longer has a template choice; the "Templates shape the edition" requirement is replaced by the design; the free text's position follows the block order; preview, account export and brand footer wording follow the design.

## Impact

- Backend: `newsletters` gets design columns (template, block order, texts, accent colour, design image); `newsletter_templates` and `newsletter_editions.template_id` are dropped after a data migration; `NewsletterSettingsController`, `NewsletterController`, `NewsletterRenderer`, `Newsletters`/`Newsletter` helpers, `NewsletterHeaderImage` (generalised for a second image), `AccountController` export, routes.
- Views: `mail/newsletter.blade.php` and `mail/newsletter-text.blade.php` become block-driven.
- Frontend: `NewsletterSettings.vue` (Templates section replaced by a Design section), `Newsletter.vue` (Template select removed), a block sorter built on the existing sortable parts, `resources/js/newsletter.js`.
- Tests: feature tests for settings, render, migration and export; JS tests for the editor.
- Public archive pages render the stored edition HTML and are unchanged.
