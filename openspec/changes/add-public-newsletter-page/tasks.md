# Tasks

## 1. Data and configuration

- [x] 1.1 Add the migration for `newsletters.header_image` and `header_image_ext` and for `newsletter_recipients.source` (default `owner`), `consent_source` and `consented_at`, with `down()`; verify with the schema test asserting the columns and that existing rows keep `owner`
- [x] 1.2 Add `NEWSLETTER_PRIVACY_URL` to `config/newsletter.php` (http(s) only, otherwise null with a logged warning) and install PHP's GD with JPEG, PNG and WebP in `docker/Dockerfile`; verify with a config test for valid, invalid and unset values and with `php -m` in a built image listing `gd` with WebP support

## 2. Owner content: description and header image

- [x] 2.1 Limit new description saves to 280 characters while keeping unchanged longer text, in `NewsletterProfile` and `NewsletterSettingsController`; verify with feature tests for 280, 281, an unchanged 900-character text and the empty description
- [x] 2.2 Add a header image service that validates (size, sniffed type, minimum 400 px, maximum 6000 px per side), re-encodes without metadata into widths 400, 800 and 1200 (never enlarged), stores under `newsletter-headers/<id>/<random>-<width>.<ext>` on the public storage disk and deletes the old files on replace and remove; verify with unit tests using generated images for the sizes, a small image, a JPEG with EXIF (none left), a GIF, a text file named `.jpg` and a 3 MB file
- [x] 2.3 Add the upload and remove actions (owner only, plan-gated like the other newsletter settings) and delete header files in `AccountDeleter`; verify with feature tests for upload, replace, remove, another user getting 404, the plan gate and files gone after account deletion
- [x] 2.4 Update the Newsletter menu: `Publish public page` label, header image preview with `Replace` and `Remove`, recommended size, description with a live `n / 280` counter, public address with a `Copy` button; verify with vitest tests for the counter and copy helper and a browser check of the menu against a scratch database
- [x] 2.5 Put the description, header image address and recipients' source and consent time into the account export; verify with the account data test

## 3. Public pages

- [ ] 3.1 Create the public Blade layout that links the built app stylesheet (with `custom.css`) and no script, takes title, description, canonical and image metadata with Open Graph and Twitter tags, and shows the header image (`srcset`, `sizes`, lazy, name as alt, width and height) or the coloured fallback banner; verify with feature tests for the tags, escaping of a hostile name, the banner without an image and no `<script>` in the output
- [ ] 3.2 Rebuild the overview page on the layout: description, sign-up block placeholder, editions newest first with number, subject and date, 50 per page with `Newer`/`Older`, 404 past the last page, the empty-state text; verify with tests for a 120-edition archive (pages 1 to 3, page 99), the empty state, hidden editions, markup in the description, ETag 304 and a query-count assertion with 600 editions
- [ ] 3.3 Move editions to `edition_<n>` (route constraint, malformed segments 404, name redirect keeping the segment), add send date, nearest published previous and next links, the back link and the subscribe teaser around the unchanged `NewsletterRenderer::public` output, and the edition's metadata with the header image as fallback; verify with tests for neighbours skipping hidden editions, first and last, `edition_abc`, `edition_0`, a bare number, the outdated-name redirect, no unsubscribe link and no remote resources in the body
- [ ] 3.4 Rename the toggle to `Publish public page` in the menu and gate the overview, editions and sign-up on it; verify with tests that every public route returns 404 while it is off and the menu shows the address while it is on
- [ ] 3.5 Add tests that the authenticated `/newsletter...` routes, the recipient confirm and unsubscribe links and the app shell still work (route protection test and a theming check that the public page includes the custom stylesheet)

## 4. Sign-up

- [ ] 4.1 Add `NewsletterRecipients::signUp` (shared validation, limits, suppression and mail with `add`; one mail per address and newsletter per 24 hours; stores source and consent time; same outcome for new, pending, confirmed and suppressed addresses) and make confirmation lift the suppression of a self-requested sign-up; verify with unit and feature tests for each address state, the 24-hour rule, the recipient and invitation limits, and an unsubscribed address that confirms and one that doesn't
- [ ] 4.2 Add the sign-up route and controller: the page renders itself with 200, 422 or 429 and `no-store`, signed-timestamp field with 3-second minimum and 1-day expiry bound to the newsletter ID, hidden honeypot, no CSRF cookie, 404 while the page is off; verify with feature tests for success, invalid address (typed text kept), honeypot, too-fast, expired and foreign tokens, and page off
- [ ] 4.3 Add the `newsletter-signup-ip` (5 per minute) and `newsletter-signup` (60 per hour per newsletter) limiters in `AppServiceProvider` and apply them to the route; verify with a test that the sixth request in a minute gets 429 with the page's message and that other newsletters and IPs are not affected
- [ ] 4.4 Build the sign-up block (email field, `Subscribe`, honeypot, privacy notice with the optional link, messages for each state, anchor for the teaser link) on the overview page, and the sign-up source for edition pages; verify with tests of the markup, messages and escaping, and a browser run of the full funnel against the scratch setup with Mailpit: visit, sign up, confirm by mail, receive the next edition, unsubscribe
- [ ] 4.5 Make the confirmation mail name the newsletter and the signup page, with strings through `__()`; show source and consent time in the owner's recipient list; verify with a mail test and a menu data test

## 5. Docs and integration

- [ ] 5.1 Update the README newsletter section for the public page (toggle, address, description limit, header image, sign-up, abuse limits, `NEWSLETTER_PRIVACY_URL`, GD requirement); verify by reading that no `Publish past editions online` or `/n/` text remains
- [ ] 5.2 Run the gates: `php artisan test` (only the two known local `.env` failures expected), `vendor/bin/phpstan analyse --memory-limit=1G`, the JS tests, a browser check of mobile and desktop widths with keyboard navigation and no CSP violations in the console, and `openspec validate add-public-newsletter-page --strict`; verify they pass
