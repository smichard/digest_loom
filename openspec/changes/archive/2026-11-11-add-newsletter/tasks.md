# Tasks

## 1. Availability and data model

- [x] 1.1 Add `config/newsletter.php` (`enabled`, `max_recipients`, `invites_per_day`, `send_per_minute`), `Newsletters::available()`, the `newsletter.available` middleware and the shared Inertia flag (design §2). Verify the "Not enabled" and "Mail not configured" scenarios with feature tests
- [x] 1.2 Add the migrations for `newsletter_templates`, `newsletter_editions` (including the partial unique index on drafts), `newsletter_items`, `newsletter_recipients`, `newsletter_suppressions` and `newsletter_deliveries`, plus their models and `User` relations (design §1). Verify that the migrations round-trip on SQLite with foreign keys on, and that a second draft per user and a second item with the same user and URL are refused by the database

## 2. Templates

- [x] 2.1 Add template saving and deleting under `/settings/newsletter/templates`: at most four, the fields and their validation (`#rrggbb`, `list`/`cards`, lengths), the built-in `Default`, and the fallback when the chosen template is deleted (design §9). Verify the "Fifth template" and "Template deleted" scenarios and the validation errors with feature tests

## 3. Current edition and link section

- [x] 3.1 Add `Newsletter::current()`, `GET /newsletter` with the current edition's props, and `PUT /newsletter` for the subject, free text and template (design §3, §4). Verify the "First visit", "After sending" and "Edit and reload" scenarios, and that a `PUT` on a sent edition is refused
- [x] 3.2 Add `POST`/`DELETE /newsletter/items` with the share-list-only check, the one-edition-per-link rule, the race-safe insert and the thumbnail copy. Verify the "Sent before", "Removed again", "Other users", "Order and content" and "Removed from the share list" scenarios, and that two parallel adds of the same URL leave one item
- [x] 3.3 Add the `newsletter` state to the share list props and the `Add to newsletter` button in `Share.vue`, shown only when newsletters are available. Verify the `share-list` scenarios "Add", "Already sent" and "Removed from the edition" with an Inertia prop test and `npm test`
- [x] 3.4 Build `Newsletter.vue` with a two-pane layout, past editions on the left, and on the right the current edition with the subject, template select, free text with debounced saving, the link section with `Remove`, and the `Preview` and `Send` controls. Add the sidebar link. Verify with `npm run build` and a browser check

## 4. AI enhancement

- [x] 4.1 Extract the provider request code from `ShareTextGenerator`, unless `add-email-digest` already did, and add `NewsletterTextEnhancer` with the built-in prompt (design §4). Verify that the existing share text tests pass unchanged, and add tests with faked OpenAI-compatible and Anthropic responses
- [x] 4.2 Add `POST /newsletter/enhance` (counts one generation, saves the result), and `Enhance with AI` with `Undo` in `Newsletter.vue`. Verify the "Enhance", "Undo", "Empty text" and "Provider fails or limit reached" scenarios

## 5. Rendering and preview

- [x] 5.1 Add `NewsletterRenderer` with the HTML (table layout, inline styles only, `list` and `cards`) and plain-text Blade views (design §5). Verify render tests for both layouts, the "Empty text" and "Unsafe input" scenarios, that no `<style>`, `<script>` or remote resource other than item pictures appears, and the "Plain-text part" scenario
- [x] 5.2 Add `GET /newsletter/preview` and the plain-text variant, with the unsubscribe placeholder. Verify the "Preview" and "Another user" scenarios, and check in a browser against the built image that the preview renders under the production CSP

## 6. Recipients

- [x] 6.1 Add recipient adding (parse, normalize, validate, suppression check, both limits, per-address results) and `NewsletterConfirmationMail` (design §7). Verify the "Add recipients", "Already listed", "Invitation limit", "Recipient limit" and "Remove and re-add" scenarios with `Mail::fake()`
- [x] 6.2 Add the public confirmation `GET`/`POST` pages, resending and removing. Verify the "Confirm", "Link scanner", "Expired link", "Resend too soon" and "Remove a confirmed recipient" scenarios
- [x] 6.3 Add the signed unsubscribe route (`GET` page, one-click `POST` excluded from CSRF) with the suppression insert. Verify the "Unsubscribe from the mail", "Mail client one-click" and "Tampered link" scenarios
- [x] 6.4 Add the Newsletter settings menu with templates and recipients (add box with results, status table, Resend, Remove), shown only when newsletters are available. Verify with Inertia prop tests (including "Other user" for recipients), `npm run build` and a browser check

## 7. Sending and delivery

- [x] 7.1 Add `POST /newsletter/send`: the checks, the guarded freeze, the snapshot and render, deliveries inserted for confirmed recipients, and jobs dispatched after commit (design §6). Verify the "Send", "Nothing to send" and "Double click" scenarios
- [x] 7.2 Add `SendNewsletterMessageJob` (claim, re-check, personal unsubscribe URL, `NewsletterEditionMail` with From, Reply-To and List-Unsubscribe headers, `RateLimited`, failure marking) on the `newsletter` queue. Verify the "Headers", "Retried job" and "Deletion during delivery" scenarios, and that a recipient who unsubscribed after the send started gets nothing
- [x] 7.3 Change the image's supervisord queue program to `--queue=default,newsletter`. Verify in the built image with `supervisorctl status` and by sending an edition to a Mailpit container

## 8. Past editions

- [x] 8.1 Add the past editions list, `GET /newsletter/editions/{number}` (`NewsletterEdition.vue` with delivery counts and polling) and `GET /newsletter/editions/{number}/view`. Verify the "View a past edition", "Change attempt", "Template edited later", "Progress" and "Other user's edition" scenarios

## 9. Export, deletion and authentication

- [x] 9.1 Add the newsletter section to the foundation's export builder, and the cleanup of the newsletter thumbnails to its deletion action (design §9). Verify the "Export" scenario and that deleting an account removes all newsletter rows and files
- [x] 9.2 Register the confirmation and unsubscribe routes outside the auth group. Verify the `authentication` scenario "Newsletter links" and that every other newsletter route redirects to `/login` without a session

## 10. Documentation and checks

- [x] 10.1 Document the `NEWSLETTER_*` variables, the consent model (double opt-in, suppression, stored times), the imprint advice for the footer, the mail provider and deliverability advice, and the queue change in README. Verify that the variables match the config
- [x] 10.2 End-to-end check with the built image, Mailpit as mail server and the fake AI provider. Create two templates, add three share list posts, enhance the text, preview it, invite two addresses, confirm one, send, and verify that only the confirmed address gets the mail, that its unsubscribe link works and that edition 1 is read-only. Open the Mailpit HTML in Gmail web and Apple Mail by forwarding a test send, and check the layout
- [x] 10.3 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-newsletter --strict`, and verify all pass

## Workflow follow-up

- Implement after `add-email-account-foundation` is applied, because the change needs its mail setup, verified emails, export and deletion.
- Coordinate with `add-email-digest` on the extracted provider request code (task 4.1) and the unsubscribe pattern.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review, and only after `add-operational-monitoring` is archived, because the `authentication` delta builds on its version. Then verify the new `newsletter` and `newsletter-recipients` main specs, the `share-list` addition and the `authentication` exceptions list.
