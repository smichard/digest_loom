# Tasks

## 1. Data model and migration

- [x] 1.1 Add the `digests` table and the `Digest` model with the `User::digests()` relation, the ten-digest limit constant and tag/`enabled`/`schedule_saved_at` fields (design decisions 1, 5); verify: a model test creates a digest, rejects a duplicate name per user and cascades on user deletion
- [x] 1.2 Add `digest_id` to `digest_deliveries`, move its unique key to (`digest_id`, `period_start`) and relate `DigestDelivery` to `Digest` (decision 2); verify: two digests of one user can have deliveries for the same `period_start`, the same digest cannot
- [x] 1.3 Write the data migration (decision 8): one "Digest" per user with saved digest settings (values, on/off state, `schedule_saved_at`), deliveries re-pointed, `digest_timezone` copied to `timezone`, `digest_*` keys deleted, `down()` best effort; verify: a migration test with enabled weekly+tagged, disabled, never-set and a user with deliveries on a deploy-day boundary asserts the digest rows, the account time zone, the kept history and that `rss:send-digests` right after the migration queues nothing twice

## 2. Account time zone

- [x] 2.1 Replace `AppSettings::digestTimezone()`/`savedDigestTimezone()` with `timezone()`/`savedTimezone()`, add `PUT /settings/account/timezone` with IANA validation and the Account menu props (decision 3); verify: tests for a valid zone, an invalid zone refused, unsaved defaults to UTC
- [x] 2.2 Add the time zone selector directly below the email in the Account menu (suggesting the browser's zone when none is saved) and remove the selector and its help text from the Digest menu; verify: in the dev server the Account menu shows the selector below the email, saving works and the Digest menu has no time zone control or leftover label

## 3. Digest settings API

- [x] 3.1 Replace `PUT /settings/digest` with the table save (decision 4): at most ten rows, name rules (1-50, unique case-insensitive), tags among the user's tags, weekday/hour ranges, plan, email and AI-provider checks, one transaction, per-row errors `digests.<i>.<field>`; verify: feature tests for the eleven-row refusal, duplicate and missing names, nothing saved when one row is invalid, kept history on rename, zero rows allowed
- [x] 3.2 Return the digests, the account time zone and the existing menu values from the Digest menu props (`digest()` in `SettingsController`) and drop the single-digest values; verify: a test of the Inertia props with two digests and with none
- [x] 3.3 Remove vanished tags from the user's digests and switch off digests left without tags when the feed list is saved (decision 9); verify: tests for a removed tag, a removed last tag and an unaffected user

## 4. Delivery engine

- [x] 4.1 Make `SendDigestsCommand` iterate enabled digests of eligible users with the account zone and the `max(schedule_saved_at, timezone updated_at)` guard (decision 5); verify: tests for two digests due together, a weekly digest on its weekday only, a changed zone not sending a passed due time, DST spring-forward and fall-back sending exactly once, a turned-off or unverified user sending nothing
- [x] 4.2 Make `SendDigestJob` work per digest: its own previous send, tags union or home page feeds, per-digest AI summary (decision 6); verify: tests for several tags, no tags, the AI summary on one of two digests, an empty period skipped and a retry not sending twice
- [x] 4.3 Name the digest in `DigestMail`'s subject and in the HTML and text headings; verify: updated `DigestMailTest` for the subject "<app name> — <name>: <n> new posts" and the heading in both parts
- [x] 4.4 Make the unsubscribe link per digest (optional signed digest id), keeping old links valid for all digests, and show the digest name on the confirmation page (decision 7); verify: tests for one digest off with another staying on, an old link switching off all, a tampered digest id refused, the mail client one-click POST

## 5. Digest menu UI

- [x] 5.1 Build the table in `Settings.vue` with `digest.js` helpers for form state and payload: rows with name, frequency, weekday (weekly), hour, tags, AI summary, On and delete, "Add digest" disabled at ten with a hint, the time zone hint, per-row errors from the server; verify: vitest tests for the helpers (add, delete, limit, payload, error mapping) pass
- [x] 5.2 Add the tag multi-select part with chips and keyboard support (decision 10); verify: a vitest/DOM test toggles tags by keyboard, and in the dev server a keyboard-only pass reaches every control and checkbox
- [x] 5.3 Check the table in a browser on desktop and phone width with 1, 3 and 10 rows, light and dark theme, in the dev server and a production build; verify: no layout break, horizontal scroll works, one Save stores everything, a bad row is marked and nothing else changes

## 6. Export, docs and regression

- [x] 6.1 Add the digests and the account time zone to the data export and per-delivery digest name (`AccountController`); verify: updated `DataExportTest` with two digests
- [x] 6.2 Update the README digest and account sections (table, ten digests, account time zone, migration note); verify: `grep -n "time zone" README.md` shows the Account menu location and no mention of a digest time zone selector
- [x] 6.3 Update or replace the old single-digest tests (`DigestSettingsTest`, `SendDigestJobTest`, `SendDigestsCommandTest`, `DigestUnsubscribeTest`, `FeatureGatingTest`, `AccountDeletionTest`); verify: `php artisan test` has only the known local-env failures, `./vendor/bin/phpstan analyse --memory-limit=1G` is clean, `npm test` and `npm run build` pass
- [x] 6.4 Rehearse the migration against a copy of production-like data and a restored backup, outside a due-time window; verify: digests and time zones match the pre-migration settings and the next 15-minute run sends nothing twice

## Workflow follow-up

- Before releasing, take a Cloud SQL backup and run the `rss-migrate` job before the worker and web services.
- Optional later: a pause toggle beyond On, sorting rows, per-digest minutes.
