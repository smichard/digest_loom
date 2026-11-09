# Tasks

## 1. Digest settings

- [x] 1.1 Add `DIGEST_ENABLED` to config and a `Digests::available()` check (enabled and `mail.configured`). Verify with unit tests for each combination
- [x] 1.2 Add the digest keys to `AppSettings` with typed getters and defaults (design §1), validating the time zone against `DateTimeZone::listIdentifiers()`. Verify unit tests for defaults, invalid values and saved values
- [x] 1.3 Add `PUT /settings/digest` (authenticated, `throttle:write`) that validates and saves the settings, refuses turning on without a verified email, and only allows the AI summary when the AI provider is set up. Verify feature tests for the "Unverified email" and "AI not set up" scenarios and for valid saves
- [x] 1.4 Add the `Digest` menu to `Settings.vue` (shown only when available; browser time zone default via `Intl.DateTimeFormat().resolvedOptions().timeZone`; tag picker from the user's tags) and add `digest` to the settings section route. Verify Inertia prop tests, `npm test`, and that `/settings/digest` returns 404 when digests are unavailable
- [x] 1.5 Document `DIGEST_ENABLED`, the menu, the AI cost note and the deliverability advice in README. Verify the variables match the config

## 2. Scheduling and exactly-once delivery

- [x] 2.1 Add the `digest_deliveries` migration with the unique `(user_id, period_start)` index and a `DigestDelivery` model. Verify that the migration round-trips
- [x] 2.2 Add a `DigestSchedule::latestDue(settings, now)` helper for daily and weekly due times in the user's time zone, including DST gaps and overlaps (design §2). Verify unit tests for Berlin spring-forward and fall-back days, weekly wrap-around, and "not due yet"
- [x] 2.3 Add `rss:send-digests` (every 15 minutes in `routes/console.php`). It selects eligible users, inserts `pending` deliveries, catches unique violations, skips periods older than one period, and queues `SendDigestJob`. Verify feature tests: two runs in one period queue one job; a user without a verified email or with digests off is skipped; `schedule:list` shows the command
- [x] 2.4 Verify with a test that the "Due time" scenario sends exactly one digest when the command runs at 07:00 and 07:15 and the job runs twice (simulated retry). (The test needs the mail, so it was committed with group 3.)

## 3. Content and mail

- [x] 3.1 Implement content selection in `SendDigestJob` (scope from `forUser()` without access tracking, `getLatest()` with the `created_at` boundary, 30 items and "and N more"; design §3). Verify feature tests for the "Scope by tag", "More than 30 posts", "Hidden feeds" and "No empty digests" scenarios, including that a quiet period's posts appear in the next digest
- [x] 3.2 Add `DigestMail` (HTML + text on the foundation's layout, subject per frequency, item title, feed, date and description, links to the app and the Digest menu). Verify render tests check the links and that no remote resources are loaded
- [x] 3.3 Mark deliveries `sent`, `skipped_empty` or `failed` with `item_count` and `sent_at`. Verify tests for each status and that `last_accessed_at` of the feeds is not changed by a digest

## 4. AI summary

- [x] 4.1 Extract the shared provider request code from `ShareTextGenerator` (headers, no redirects, key redaction, error mapping) so both generators use it. Verify that the existing `ShareTextGeneratorTest` and share list tests pass unchanged
- [x] 4.2 Add `DigestSummaryGenerator` with the built-in prompt and a 30-second timeout (design §4). Verify tests with faked OpenAI-compatible and Anthropic responses
- [x] 4.3 Wire the summary into `SendDigestJob`: `Quota::useGeneration()` first, and on failure or an exceeded quota send without it. Verify the "Summary included", "Provider fails", "Generations used up" and "Markup in the summary" scenarios

## 5. Unsubscribe

- [x] 5.1 Add the signed `digest.unsubscribe` route (public, `throttle:read`): GET shows the confirmation page, POST turns the digest off and is exempt from CSRF only for this route (design §5). Verify the "Unsubscribe from the email", "Mail client one-click" and "Tampered link" scenarios
- [x] 5.2 Add the `List-Unsubscribe` and `List-Unsubscribe-Post` headers to `DigestMail`. Verify a test that inspects the sent message's headers

## 6. Integration checks

- [x] 6.1 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-email-digest --strict`, and verify all pass
- [x] 6.2 Browser and mail check on a scratch server with `MAIL_MAILER=log`, `DIGEST_ENABLED=true`, and a user with a verified email and fixture feeds. Turn on a daily digest for the current hour, run `rss:send-digests` and the queue, and verify the logged mail's content, unsubscribe link and headers; then unsubscribe through the link

## Workflow follow-up

- Implement after `add-email-account-foundation` is applied, since this change depends on its mail and verified email.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review, and only after `add-email-account-foundation` is archived, because the `authentication` delta builds on its version. Then verify the new `email-digest` main spec and that the `authentication` exceptions list includes both the email link pages and the unsubscribe link.
