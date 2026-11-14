# Tasks

The three epics are independent and can ship in any order.

## 1. Epic 1: Per-edition header image

- [x] 1.1 Add the migration that adds `header_image*` to `newsletter_editions`, copies each newsletter's `design_image*` into its current draft edition, then drops `newsletters.design_image*` (and `NewsletterEdition` fillable/casts and docblock); verify with a feature test for a newsletter with an image, one without, and one without a draft, that `migrate:rollback` runs on SQLite and restores the values, and that a sent edition's snapshot is unchanged.
- [x] 1.2 Make the design `NewsletterHeaderImage` operate on an edition (`store`, `remove`, `sources`, `paths`, file clean-up with the sent-edition guard), keeping the public page's image on the newsletter; verify with the existing image tests moved to the edition: upload, wrong type, 3 MB, 399 px, EXIF removed, widths, replace, remove, files kept for a sent edition, public page image untouched.
- [x] 1.3 Add `POST`/`DELETE /newsletter/image` to `NewsletterController` (owner only, draft only, edition `number` in the request) and remove the `settings/newsletter/design/image` routes and actions; verify with feature tests for success, refusal messages, a sent edition (refused), a stale edition number, and another user (404).
- [x] 1.4 Make `NewsletterRenderer::snapshot()` and the draft preview read the edition's image, update `NewsletterDesign` (`props`, `limits`, no `image`) and the export in `AccountController` and deletion in `AccountDeleter` (editions' images); verify a draft preview shows the image, a later image change doesn't alter a sent edition's mail or archive page, the export contains each edition's image address, and account deletion removes the files.
- [x] 1.5 Remove the `Header Image` section and its upload code from `NewsletterDesign.vue`, and give the `header_image` row an explanation that the image is set on the newsletter page; verify with JS tests that no upload control is rendered in the design editor.
- [x] 1.6 Add the `Header Image` section to `Newsletter.vue`, below the `Primary text` field, shown only while the `Header image` block is on, with the recommended size, preview, `Upload image`/`Replace` and `Remove`, and the image limits and status messages; verify with JS tests for visibility with the block on and off, upload, refusal message and remove, and in the browser (desktop and 320 px, light and dark) for a real upload.

## 2. Epic 2: Primary and secondary text

- [x] 2.1 Add the migration that adds `newsletter_editions.secondary_text`, copies `design_closing` into the current draft edition, then drops `newsletters.design_closing`; verify with a feature test for a draft with and without a closing text and a rollback on SQLite.
- [x] 2.2 Remove `closing` from `NewsletterDesign` (defaults, `of`, `rules`, `messages`) and from the design save in `NewsletterSettingsController`; verify the design save tests for valid input, the footer's 2000/2001 limit, and that a posted `closing` is ignored and never changes an edition.
- [x] 2.3 Save `secondary_text` with the edition (`NewsletterController::update`, max 2000, draft only, with the edition number) and expose it in the page props; make `NewsletterRenderer::snapshot()` and the mail, text and archive views use it under the existing `closing` key; verify with feature tests for save, 2001 characters, a sent edition (refused), per-edition independence, escaped markup, block off (kept but not rendered) and an old snapshot that still renders.
- [x] 2.4 Rename the labels in `resources/js/newsletter.js` and the UI texts: `Primary text` and `Secondary text` in the block list, descriptions and placeholders, and the edition page's field label (`Primary text`) and body-off note; add the `Secondary text` row explanation (no textarea) to `NewsletterDesign.vue`; verify with JS tests for the labels and the missing textarea, and a test that fails if `Body text` or `Closing text` appears in `resources/js` or `resources/views`.
- [x] 2.5 Add the `Secondary text` field to `Newsletter.vue`, shown only while the `Secondary text` block is on, saved automatically like the primary text and sent with the edition number; verify with JS tests for visibility with the block on and off, the debounced save and the kept text after switching the block back on, and in the browser for a save and reload.
- [x] 2.6 Include `secondary_text` in each edition of the account export and update the newsletter docs (README or `docs/`, wherever the design editor is described) for the two renamed blocks and where each is written; verify the export test and that the documented screens match the app.

## 3. Epic 3: Public pages

- [x] 3.1 Add `resources/js/public-theme.js` (read `localStorage['newsletter-theme']` in a `try/catch`, set `data-theme` before first paint, wire the toggle, tolerate unavailable storage) as a Vite entry loaded from `newsletter/layout.blade.php` as a same-origin script in `<head>`; verify with JS unit tests for a stored light/dark value, an invalid value, throwing storage, and the system theme, and that the CSP header is unchanged.
- [x] 3.2 Add the theme toggle button to the brand header (`hidden` until the script shows it, `aria-pressed`, label `Switch to dark theme`/`Switch to light theme`, sun/moon SVG with the `dark:` variant, focus outline) for the overview, edition and sign-up pages, and keep the edition content box as sent; verify with feature tests that each public page contains the toggle and the script tag and no inline script, and in the browser: switch on each page, remembered across pages, first paint without a flash, keyboard use, `system` default, and the edition box readable in dark, at desktop and 320 px.
- [x] 3.3 Update the specs' "runs without scripts" behaviour in the existing public page tests (the page and the sign-up form work, the toggle is absent without script); verify with the updated tests green.
- [x] 3.4 Add `newsletter/partials/icon-linkedin.blade.php` (Font Awesome Free `linkedin` brand SVG with the CC BY 4.0 licence comment) and use it in `archive.blade.php` instead of the word, with `aria-label="LinkedIn"`, the same `href`, `target` and `rel`, a 44 px tap target and a focus outline; verify with feature tests for the icon with an address (link name and target, no visible text) and nothing without one, and in the browser in both themes.

## 4. Integration

- [x] 4.1 Run `php artisan test` and `npm test` green, run `openspec validate per-edition-newsletter-content-and-public-theme --strict`, and walk through one edition end to end in the browser (header image, primary and secondary text, preview, send, archive page, public pages in both themes); verify the sent mail and the archive page show that edition's own image and secondary text, and a following draft starts empty.

## Workflow follow-up

- Archive the change after review (`/opsx:archive`).
- Track the work in beads as one epic per group above if the team wants issue-level tracking; this plan does not create beads issues.
