# Tasks

## 1. Data model

- [x] 1.1 Add the migrations for `newsletters`, `newsletter_handles` (unique `handle`, partial unique index on `newsletter_id` where `retired_at IS NULL`) and `newsletter_editions.published` (default true), the `Newsletter` and `NewsletterHandle` models and the `User` relation (design §1). Verify that the migrations round-trip on SQLite with foreign keys on, that the database refuses a second current handle per newsletter and the same handle twice, and that deleting a user removes both new tables' rows

## 2. Names and handles

- [x] 2.1 Add the handle derivation and the reserved list (design §2), with a matching JS function in `resources/js/newsletter.js`. Verify with PHP and vitest tests that "Running On Clouds" gives `running_on_clouds`, "Café, Bar & Co." gives `cafe_bar_co`, that both sides agree on a shared list of cases, and that short and reserved handles are refused
- [x] 2.2 Add `PUT /settings/newsletter/profile` (name, introduction, archive toggle) with the claim transaction: retire on rename, reclaim by the same newsletter, refuse taken or recently retired handles, and free them after 90 days. Verify the `newsletter` scenarios "Handle from the name", "Taken", "Reserved or too short", "Rename" and "Taking it back", the 90-day expiry with a moved clock, and that two parallel claims of the same handle leave one owner

## 3. Sender address

- [x] 3.1 Add `NEWSLETTER_FROM_DOMAIN` to `config/newsletter.php` with hostname validation and fallback, and `Newsletters::sender()`. Use it in `NewsletterEditionMail` (sent from the job) and `NewsletterConfirmationMail`, with the newsletter name as sender name (design §3). Verify the "Newsletter address", "No newsletter domain", "Headers" and "Confirmation from the newsletter" scenarios with the array mailer, and that an invalid domain falls back with a logged warning
- [x] 3.2 Require a name for sending: the send check, the `send` props and the `sendBlockers` message. Verify the "Nothing to send" scenario without a name, with a feature test and vitest

## 4. Public archive

- [x] 4.1 Add the `<!--archive-nav-->` and `<!--unsubscribe-->` markers to the edition view, and the public-edition transform with the fallback for editions without markers (design §4). Verify with render tests that the public variant has no unsubscribe link or marker, contains the back bar, and that an old edition without markers is handled
- [x] 4.2 Add `GET /n/{handle}` and `GET /n/{handle}/{number}` outside the auth group (`throttle:read`, `newsletter.available`), with the archive Blade view, the redirect of retired handles and the 404 rules. Verify the `newsletter-archive` scenarios "Off by default", "Turned on", "List", "Nothing published yet", "Unsafe introduction", "Read an edition", "Hidden edition", "Old link" and "Suspended account", and that no recipient address appears in either page

## 5. Publish / Hide

- [x] 5.1 Add `PUT /newsletter/editions/{number}/published`, the `published` and `archive_public` props, and the `Publish`/`Hide` button on the past editions in `Newsletter.vue`, shown only while the archive is public (design §5). Verify the "Hide", "Default", "Archive not public", "Other user" and "Hiding changes nothing else" scenarios with feature tests, and `npm run build`

## 6. Settings menu and plain-text links

- [x] 6.1 Add the "Newsletter" section to the settings menu: name with live handle, sender address and archive URL, the introduction, the toggle and the link while public. Make the confirmation mail name the newsletter (design §6). Verify with Inertia prop tests, vitest for the live preview helper, and `npm run build`
- [x] 6.2 Remove the `Plain text` links from `Newsletter.vue` and `NewsletterEdition.vue` and the `?format=text` handling of the preview and edition view routes (design §8). Verify the "No plain-text link" scenario, and that the edition mail still has its plain-text part

- [x] 6.3 Head every edition with the newsletter name: drop `newsletter_templates.title`, store the name as the snapshot's title, default new subjects and the confirmation mail to the name, remove the `Newsletter title` field and label the template's name `Template name` (design §7). Verify the "First visit", "Before a name" and "Heading" scenarios with feature tests, the template form helper with vitest, that a sent edition keeps its heading after a rename, the README, and `npm run build`

## 7. Export, authentication and documentation

- [x] 7.1 Add the newsletter name, handle, introduction, archive toggle and each edition's published state to the export, and check that account deletion frees the handles. Verify the "Export" and "Handle freed" scenarios
- [x] 7.2 Add the archive routes to `RouteProtectionTest`'s public routes and a test for the `authentication` scenario "Newsletter archive"
- [x] 7.3 Document the newsletter name and handle rules, `NEWSLETTER_FROM_DOMAIN` with the provider and inbound-mail advice, the public archive and Publish/Hide in README and `.env.example`, and note that newsletters stay off unless `NEWSLETTER_ENABLED=true`. Verify that the variables match the config

## 8. Checks

- [x] 8.1 Browser check with the built image and Mailpit: name a newsletter, send an edition with `NEWSLETTER_FROM_DOMAIN` set and check its From in Mailpit, turn on the archive, open `/n/<handle>` and an edition signed out, hide it and check the 404, rename and check the redirect. Check the public pages under the production CSP
- [x] 8.2 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-newsletter-publishing --strict`, and verify all pass

## Workflow follow-up

- Implement and archive after `add-newsletter`: this change modifies its `newsletter`, `newsletter-recipients` and `authentication` deltas, and `openspec archive` refuses the MODIFIED deltas until those specs exist.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review, then check the `newsletter-archive` main spec and the changed `newsletter`, `newsletter-recipients` and `authentication` requirements.
