# Tasks

## 1. Data and design model

- [x] 1.1 Add the migration for the `newsletters.design_*` columns, copy each user's first template into their newsletter row, then drop `newsletter_editions.template_id` and `newsletter_templates`; verify with a feature test for a `Cards` template, a user with no template and a user with several, and that `migrate:rollback` runs on SQLite.
- [x] 1.2 Add `NewsletterDesign` (presets `list`/`cards`/`grid`, block keys, defaults, validation of blocks, texts and `#rrggbb`) and give `Newsletter` the design attributes; remove `NewsletterTemplate`, the `template` relations and their user-model entries; verify with unit tests for valid and invalid blocks (missing `links`, duplicate, unknown key) and defaults.
- [x] 1.3 Add `saveDesign` to `NewsletterSettingsController` (and the route), return the design and its limits in the menu data, and remove the template save/delete actions and routes; verify with feature tests for save, each invalid input, 2000/2001-character texts, another user and the missing newsletter name.

## 2. Header image

- [x] 2.1 Generalise `NewsletterHeaderImage` for a column prefix and folder, add upload and remove routes for the design image (owner only), and keep old files when a sent edition's stored HTML references them; verify with feature tests for upload, wrong type, 3 MB, 399 px, replace, remove, kept-for-sent-edition and 404 for another user, and that the public page image tests still pass.
- [x] 2.2 Delete the design image files with the account and add the design to the account export in `AccountDeleter` and `AccountController`; verify with export and deletion tests.

## 3. Rendering

- [x] 3.1 Change `NewsletterRenderer::snapshot()`/`render()` to the design shape with a fallback for old snapshots, and drop the template parameters from `Newsletter::current()` and the draft saves; verify an old-shaped snapshot still renders as before and a new one carries the preset, blocks and image sources.
- [x] 3.2 Make `mail/newsletter.blade.php` block-driven with partials per block and a links partial each for list, cards and two-column cards (inline styles, pair rows, odd last card), keeping the `<!--content-->`, unsubscribe and brand-footer markers; verify the order, the three layouts, off and empty blocks and escaped markup in feature tests, and that `noHardcodedColours` still passes.
- [x] 3.3 Make `mail/newsletter-text.blade.php` follow the block order; verify the text part for two different orders.
- [x] 3.4 Update the preview, send and archive paths that read the old template values; verify a draft preview follows a design change, a sent edition does not, and the public archive page of an old and a new edition renders.

## 4. Editor UI

- [x] 4.1 Add the three SVG template icons as a radio group in `NewsletterSettings.vue` replacing the Templates section, with accent colour and tagline; verify with JS tests that choosing, keyboard focus and the saved payload are right, and look at it at desktop and 320px, light and dark.
- [x] 4.2 Add the block list with on/off switches, per-block text fields and drag, touch and keyboard reordering by reusing the sortable parts; verify with JS tests for move, switch on (goes last), switch off, `Links` without a switch, and that the link section's own sorter tests still pass.
- [x] 4.3 Add the `Header Image` section directly above the block list, shown only while the `header_image` block is on, with recommended size, preview, `Replace` and `Remove`; verify with JS tests for visibility and in the browser for upload, refusal message and remove.
- [x] 4.4 Remove the `Template` select and `template_id` from `Newsletter.vue`, update the free-text label, and show a note when the body block is off; verify the edition page tests and a manual save-reload.

## 5. Check

- [x] 5.1 Update the existing newsletter tests that mention templates, run `php artisan test` and `npm test` green, and confirm `openspec validate customize-newsletter-templates --strict` passes.
- [x] 5.2 Send a test edition with each preset to a mail catcher and check header image, order, two columns, footer and unsubscribe in the HTML and text parts; fix any layout defect.
- [x] 5.3 Update the code comments, README or docs that describe user templates.
