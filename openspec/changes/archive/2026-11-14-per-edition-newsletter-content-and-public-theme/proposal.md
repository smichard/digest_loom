# Proposal

## Why

The newsletter design holds two things that belong to a single edition: the header image and the closing text. Both sit in Settings → Newsletter, so every edition shows the same image and the same closing words, and the owner must leave the page where they write an edition to change them. The block names `Body text` and `Closing text` also say little about their role. Separately, readers of the public overview and edition pages are stuck with the operator's theme, and the author's LinkedIn link is a plain word where an icon is the norm.

## What Changes

The work is three epics. Each can be built and released on its own.

**Epic 1: Per-edition header image**
- The header image of edition mails becomes a property of the draft edition. The owner uploads, replaces and removes it on the newsletter page (`/newsletter`), in a `Header Image` section that appears only while the design's `Header image` block is on.
- The `Header Image` section leaves the design editor in Settings → Newsletter. The block's row in the design editor stays, and says the image is set on the newsletter page.
- A sent edition keeps its image, as today. A new draft starts without an image.
- **BREAKING (data):** the design-level header image is removed. On deployment, an existing design image moves to the current draft edition, so nothing is lost and sent editions are unchanged.

**Epic 2: Primary and secondary text**
- The design block `Body text` is renamed `Primary text` and `Closing text` is renamed `Secondary text`, in the design editor, the newsletter page and the specs.
- The secondary text becomes a field of the edition (up to 2000 characters, plain text), written on the newsletter page, saved automatically like the primary text. The field is shown only while the `Secondary text` block is on in the design.
- The design editor no longer has a text field for it. The block row only explains that the text is written on the newsletter page.
- **BREAKING (data):** `design_closing` is removed. On deployment its text moves to the current draft edition's secondary text. Sent editions are unchanged.
- The edition page labels its main field `Primary text` (it was `Your text`, "the body text of the design").

**Epic 3: Public pages**
- The overview page, the edition pages and the sign-up page get a light/dark switch. The visitor's choice is kept in the browser and wins over the operator's theme on later visits to any public newsletter page.
- On the overview page the author's `LinkedIn` text link becomes the Font Awesome LinkedIn brand icon, with an accessible name and the same link target.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `newsletter-design`: the block names, the header image moving to the edition, and the secondary text leaving the design editor.
- `newsletter`: the edition's secondary text and header image, the primary text label, and the account export.
- `newsletter-public-page`: the theme switch, which also changes the "runs without scripts" requirement.
- `newsletter-archive`: the LinkedIn icon on the overview page.

## Impact

- **Database:** migration adds `newsletter_editions.secondary_text` and the edition header image columns (`header_image`, `header_image_ext`, `header_image_width`, `header_image_height`), moves the data from `newsletters.design_closing` and `newsletters.design_image*`, then drops those columns. Must roll back on SQLite.
- **Backend:** `NewsletterDesign` (defaults, rules, props, no closing text), `NewsletterHeaderImage` (owner is an edition instead of the newsletter for the design image), `NewsletterController` (edition save, image routes, props), `NewsletterSettingsController` (design image routes removed), `NewsletterRenderer` and the mail, text and archive views (read the edition's values), `AccountController` export, `AccountDeleter`.
- **Frontend:** `Parts/NewsletterDesign.vue`, `Pages/Newsletter.vue`, `resources/js/newsletter.js` (block names, form), a new small script for the public theme switch, `newsletter/layout.blade.php` and `newsletter/archive.blade.php`.
- **Security:** the CSP forbids inline scripts, so the theme switch ships as a same-origin script file. No CSP change.
- **Dependencies:** none. The Font Awesome icon is inlined as SVG (Font Awesome Free, CC BY 4.0), which avoids a webfont and a package.
- **Not affected:** sent editions, the public page's own header image, the share list and the mail's recipient-facing layout.
