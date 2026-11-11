# Tasks

## 1. Data and model

- [x] 1.1 Add a migration that gives `newsletters` a unique, not-null `public_id` (12 characters of `[a-z0-9]`, filled for existing rows, retried on conflict) and drops `newsletter_handles`; verify with `php artisan test --filter=NewsletterPublishingSchemaTest` updated to assert the column, the unique index, backfilled rows and the dropped table
- [x] 1.2 Make `Newsletter` generate its `public_id` on create and never change it, and add the name-in-URL method (the `-` form with the `newsletter` fallback); remove `NewsletterHandle`, its relations and its unit test; verify with a new unit test for ID format, uniqueness, immutability on rename and the name segment of "Café, Bar & Co." (`cafe-bar-co`) and "!!!" (`newsletter`)
- [x] 1.3 Simplify `NewsletterProfile::save` to create-or-update of name, introduction and archive toggle, with no handle claim and no uniqueness or reserved-name refusals, and update its profile data to expose the ID; verify with updated `NewsletterProfileTest` covering a name shared by two users, a rename keeping the ID, and the 3 to 60 character limit

## 2. Archive

- [x] 2.1 Replace the `/n/{handle}` routes with `newsletter/{id}/{name?}/{number?}` (ID constrained to 12 `[a-z0-9]`, sessionless group, same throttle and availability middleware); change `NewsletterArchiveController` to look up by ID, apply the 404 checks first, then 301 to the canonical name segment; verify with feature tests for the list, an edition, a hidden edition, an unknown ID, `/n/<handle>` returning 404, an outdated and a missing name redirecting (edition number kept), a hidden archive returning 404 instead of redirecting, suspended and plan-gated 404s, and two newsletters with one name showing only their own editions
- [x] 2.2 Add a test that the signed-in and recipient routes under `/newsletter` (`/newsletter`, `/newsletter/preview`, `/newsletter/editions/1`, `/newsletter/confirm/<token>`, `/newsletter/unsubscribe/1`) are not shadowed by the archive route, and update `RouteProtectionTest` if it lists the old public paths

## 3. Sender and export

- [x] 3.1 Change `Newsletters` to send from `<public_id>@<NEWSLETTER_FROM_DOMAIN>` and update `config/newsletter.php`'s comment; verify with updated `NewsletterSendTest` for the ID address, two same-named newsletters sending from different addresses, and the unchanged no-domain case
- [x] 3.2 Put the newsletter ID instead of the handle into the account export and remove the handle wording from deletion; verify with updated `NewsletterAccountDataTest` for the export's ID and archive 404 after deletion

## 4. Menu

- [x] 4.1 Pass the ID, archive base and sender domain to the Newsletter menu in `SettingsController`; update `NewsletterSettings.vue` and `resources/js/newsletter.js` to show the sender address and archive link from the ID and the typed name's URL form, with no handle line and no "choose a name first" dependency on a handle; verify with updated `tests/js/newsletter.test.js` (preview for a name, for "!!!", before the first save) and by checking the menu in the browser against a scratch database

## 5. Docs and integration

- [x] 5.1 Update the README newsletter section (name rules, sender address, archive address, the removal of handle reservation, and a note that existing archive links and sender addresses change on upgrade); verify by reading that no `handle` or `/n/` reference remains in `README.md`
- [x] 5.2 Run the full gates: `php artisan test` (expect only the two known local `.env` failures), `vendor/bin/phpstan analyse --memory-limit=1G`, the JS tests and `openspec validate assign-newsletter-ids --strict`; verify they pass
