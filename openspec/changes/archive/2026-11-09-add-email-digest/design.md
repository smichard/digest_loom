# Design

## Context

- **Feeds and posts:**
  - Feeds are refreshed for all followers every five minutes by `rss:update-feeds` (`ConfiguredFeedProvider::allFollowed()`), not only when someone views them.
  - Posts carry `published_at` (from the feed) and `created_at` (first stored).
  - Posts are pruned after `APP_PRUNE_POSTS_AFTER_DAYS` (default 90).
- **Post queries:** `PostProvider::getLatest()` returns a page of posts for a `ConfiguredFeedList`, with duplicates collapsed, and accepts an extra query condition. `ConfiguredFeedProvider::forUser()` gives a user's feeds, and `getVisible()` / `getForTag()` give the home-page and tag scopes.
- **AI calls:** `ShareTextGenerator` calls the user's AI provider (OpenAI-compatible or Anthropic) through `SafeHttp` with their key and settings from `AppSettings`. `Quota::useGeneration()` counts AI generations per user per 24 hours.
- **Settings:** per-user settings are key/value rows (`AppSettings::save`).
- **Mail:** `add-email-account-foundation` provides queued mailables with HTML and text parts, `APP_URL` link building, `mail.configured`, and verified emails (`users.email_verified_at`).

## Goals / Non-Goals

**Goals:**
- Exactly-once delivery per user and period, safe across scheduler overlaps, queue retries and restarts.
- The digest reuses the app's scopes and duplicate collapsing, so it matches what the user sees.
- An AI failure never blocks or delays the digest.

**Non-Goals:**
- Bounce and complaint processing. The operator's mail provider handles suppression; this can follow with monitoring.
- Per-feed digest frequency, several digests per user, or digests to addresses other than the account email.
- Editable digest prompts. One built-in prompt; this can be revisited later.
- Read tracking or open tracking.

## Decisions

### 1. Settings and delivery record
Digest settings are `AppSettings` keys:
- `digest_enabled`
- `digest_frequency` (`daily` | `weekly`)
- `digest_weekday` (1–7)
- `digest_hour` (0–23)
- `digest_timezone` (an IANA name, validated against `DateTimeZone::listIdentifiers()`)
- `digest_tags` (a JSON list; empty means home-page scope)
- `digest_ai_summary`

A new table, `digest_deliveries`, records each digest:
- `user_id` (cascade)
- `period_start` (UTC)
- `status` (`pending` | `sent` | `skipped_empty` | `failed`)
- `item_count`, `summary_included`, `sent_at`
- a unique index on `(user_id, period_start)`

The unique row is the exactly-once guard. The "since" boundary for content is the `created_at` of posts after the last delivery that was `sent`.
- *Alternative: only a `digest_last_sent_at` setting.* Rejected. It can't make two concurrent workers agree, and it leaves no history for support or monitoring.

### 2. Scheduling every 15 minutes in the user's time zone
`rss:send-digests` runs every 15 minutes from the scheduler. For each user with digests on, a verified email and digests available, it works out the most recent due time at or before now in the user's time zone:
- daily: today or yesterday at `digest_hour`
- weekly: the last `digest_weekday` at `digest_hour`

The due time is converted to UTC as `period_start`. If no `digest_deliveries` row exists for it, the command inserts one as `pending` and queues `SendDigestJob`. A unique violation means someone else already did, and the command skips. Due times older than one period (e.g. after downtime) are not sent late. Only the latest due period is considered.

Daylight saving is handled by building the due time with Carbon in the user's zone. A non-existent local hour (spring forward) moves to the next valid time. A repeated hour (fall back) takes the first occurrence.
- *Alternative: queue delayed jobs per user at save time.* Rejected. Changing settings, restarts and DST would all need rescheduling, while a periodic scan stays correct and simple.

### 3. Content selection
`SendDigestJob` builds the scope from `ConfiguredFeedProvider::forUser()`: `getVisible()` for the home scope, or the union of `getForTag('#'.$tag)` over the chosen tags. It calls `PostProvider::getLatest($feeds, 30, 1, $condition)` with the condition `created_at > boundary`. The boundary is the previous `sent` delivery's `period_start`, or one period back for the first digest.
- `hasMore` together with a count query gives the "and N more" line.
- `created_at` is used instead of `published_at` so posts with back-dated or missing-time `pubDate` aren't skipped when a feed publishes late. It also matches "new since your last digest".

Zero posts → the delivery becomes `skipped_empty` and no mail is sent. Because the boundary is the last `sent` digest, the next digest covers the quiet periods too.

The job does not update `last_accessed_at` (the provider is built without access tracking, as `allFollowed()` already does), so digests don't keep otherwise unused posts alive.

### 4. AI summary
A new `DigestSummaryGenerator` reuses the provider plumbing of `ShareTextGenerator`. The shared request code moves into a small trait or base class, so both send the same headers, follow no redirects and redact keys in logs. It uses a built-in system prompt: neutral overview, at most 120 words, no links, no claims beyond the input. The user message lists title, feed and description for each item.

Before calling the provider, the job calls `Quota::useGeneration()`. A `QuotaExceeded` or `ShareTextException` from the provider is caught, the summary is left out, and the delivery records `summary_included = false`. The AI call has its own 30-second timeout, and the job's timeout is 90 seconds, so a slow provider cannot hold the digest beyond the scheduler tick.

The summary is rendered with `{{ }}` in HTML and as plain text, so markup in model output is shown literally (prompt injection from feed content can't add links or HTML). Model output is never parsed for links.

### 5. Unsubscribe
The unsubscribe URL is an `APP_URL` link signed with Laravel's `URL::signedRoute('digest.unsubscribe', ['user' => $id])`, without expiry, so old digests still work. `GET` shows a page with a "Turn off digest" button. The same URL accepts `POST` with `List-Unsubscribe=One-Click` (RFC 8058), and the page's button posts there too. Both set `digest_enabled = 0`. The route is public, `throttle:read`, and excluded from CSRF for the one-click POST only. A signature failure renders "This link is invalid."

The headers `List-Unsubscribe: <https://…>` and `List-Unsubscribe-Post: List-Unsubscribe=One-Click` are added to the digest mailable.
- *GET shows a page instead of unsubscribing directly:* link scanners would otherwise unsubscribe people, the same reason sign-in links use a confirmation page.

### 6. Mail
`DigestMail` is a queued mailable on the foundation's base. It has no images and no tracking. Post links are the original post URLs (http/https only, as stored). Subject: "Your daily digest: 12 new posts" or "Your weekly digest: …". The send is part of `SendDigestJob` rather than a second queued step, so the delivery row reaches `sent` only after the mailer accepted the message. A final failure marks the delivery `failed`.

## Risks / Trade-offs

- **[Risk]** Mail volume and reputation: sending digests to many users can hurt deliverability. → Opt-in only, one-click unsubscribe headers, no empty digests, verified addresses only. The operator uses a proper mail provider (README).
- **[Risk]** AI cost surprises for users. → The summary is off by default, counts against the existing daily generation limit, and the menu says that it uses the user's own provider and key.
- **[Risk]** Prompt injection via feed content. → Output is plain text with no links and no actions, shown only to the user who owns the feeds.
- **[Trade-off]** Downtime longer than a period skips the missed digest instead of sending a late one. → Avoids a burst of stale digests. The next digest covers the posts.
- **[Risk]** A busy scheduler tick queues many digests at once (everyone at 07:00). → The queue worker sends them in order. Delivery within 15 minutes is required, and if needed a second worker can be added.

## Migration Plan

1. Migration: the `digest_deliveries` table. There are no changes to existing tables.
2. Deploy: nothing is sent until `DIGEST_ENABLED=true`, mail is configured, and users turn digests on.
3. Rollback: disable `DIGEST_ENABLED`, then roll back the migration. Settings keys left behind are ignored.

## Implementation Notes

Deviations from the plan above, found while implementing it on the current code.

### Digest settings (group 1)
- `DIGEST_ENABLED` lives in a new `config/digest.php` (`digest.enabled`), and the check is `App\Digest\Digests::available()`. `phpunit.xml` pins `DIGEST_ENABLED=false` so a local `.env` can't leak into the tests.
- "The AI provider is set up" is `AppSettings::hasAiProvider()`: an endpoint, a model and a readable key, or no key for `openai_compatible`. This is the same condition `ShareTextGenerator` refuses on.
- `PUT /settings/digest` accepts only tags that the user's feeds have. The menu leaves out saved tags that no feed has any more, so the next save doesn't fail on them.
- The Digest menu sits between Social Media and Account. The JS tests cover modules, not components, so the form logic (browser time zone default, the tag scope, the summary only with a provider) is in `resources/js/digest.js` with its own tests. When the browser's time zone isn't one PHP knows, the menu suggests UTC.
- The switch can't be turned on without a verified email, but a digest that is already on can still be turned off.

### Scheduling and exactly-once delivery (group 2)
- A digest switched on (or its settings saved) after a due time starts with the next due time. Otherwise `latestDue()` would send last Monday's weekly digest at once when a user saves on Wednesday, against the "Weekly on Monday" scenario. The time of the last save is the `updated_at` of the `digest_enabled` settings row, which every save of the menu writes.
- `latestDue()` is never more than one period back, so "only the latest due period, not sent late" needs no extra check. It takes the frequency, weekday, hour and time zone instead of the settings object, so it is a pure function with unit tests that need no database. `previous()` gives the due time one period earlier, used as the boundary of the first digest.
- PHP resolves a repeated local hour (fall back) to its second occurrence. `DigestSchedule` moves it to the first one, as planned.
- `SendDigestJob` has `$timeout = 75` instead of 90, because the database queue's `retry_after` is 90 seconds and a job must time out before it can be handed to a second worker. It has 3 tries with the account mail's backoff, and a final failure marks the delivery `failed`.
- `rss:send-digests` is always scheduled (every 15 minutes, without overlapping) and exits at once while digests are not available, so `schedule:list` shows it on every installation.
- The digest deliveries are deleted with the account through the foreign key (`cascadeOnDelete`); the account deletion test checks this.
- Task 2.4 (exactly one mail across two scheduler runs and a retried job) needs the mail, so its test is part of group 3.

### Content and mail (group 3)
- A digest covers the posts first seen after the previous `sent` digest's due time **and up to its own due time** (`created_at <= period_start`). The upper bound was added so a post stored between the due time and the moment the job runs isn't listed twice; it goes into the next digest instead.
- `ConfiguredFeedProvider::forUser()` got a `trackAccess` parameter (default `true`). The job passes `false`, so a digest doesn't touch `last_accessed_at`.
- The tag scope uses `getForTag()` like the tag page, so a hidden feed with a chosen tag is included, as on that page. Only the home scope leaves hidden feeds out.
- "and N more" counts the posts of the period minus the 30 fetched ones, before duplicates are collapsed, so N can be slightly higher than the stories not shown. The subject counts listed plus N.
- `DigestMail` extends `AccountMail` for the layout, the sender and the queue settings, but the job sends it with `sendNow()`, as planned: a plain `send()` of a `ShouldQueue` mailable would queue it again and the delivery could be marked sent before the mailer accepted it. Post links that are not http(s) are shown as text.
- When the digest was turned off, or the email is no longer verified, between queueing and sending, the job deletes the pending row and sends nothing. There is no status for this; without the row, turning the digest on again in the same period lets the next tick queue it.
- Post dates are shown in the digest's time zone as `Mon 9 Nov, 07:30` (Carbon `format()`, since the image has no intl).
- The data export lists the digest deliveries (`digest_deliveries`), and the README says so; this adds a `data-export` delta. The digest settings were already in the export as saved settings.

### AI summary (group 4)
- The shared provider code is a class, `App\Share\AiClient::complete($settings, $systemPrompt, $userMessage, $timeout)`, rather than a trait: setup checks, the OpenAI and Anthropic requests through `SafeHttp` without redirects, key redaction in the log, the error messages and the empty-reply check. `ShareTextGenerator` keeps only its prompt, user message and 60-second timeout; its tests pass unchanged. Failures stay `ShareTextException`, so the name now covers digest summaries too.
- `DigestSummaryGenerator` lives in `App\Digest` with the other digest code, not in `App\Share`.
- The job checks `hasAiProvider()` before counting a generation, so a provider removed after the summary was switched on costs nothing and makes no request.
- The summary is only generated on the job's first attempt. A retry after a mail failure sends the digest without a summary instead of paying for a second one.
- Without the summary a short info line is logged ("Digest sent without its summary", with the reason), so an operator can see why.

### Unsubscribe (group 5)
- The signature is relative (`URL::signedRoute(..., absolute: false)` behind `MailUrl::to()`, checked with `hasValidRelativeSignature()`), so it covers path and query but not the host. The link then works on APP_URL whatever host the job ran with, and also behind a proxy that presents another host.
- The route is `/digest/unsubscribe/{user}` with a numeric user ID, without route model binding, so a deleted account's link says "This link is invalid." instead of 404. The POST answers JSON (403 for an invalid link).
- The CSRF middleware of Laravel 13 is `PreventRequestForgery`; the POST route is excluded from it with `withoutMiddleware()`, all other routes keep the check (tested).
- The page reuses the shared confirmation page `EmailLink.vue` (purpose `digest_unsubscribe`, "Turn off digest"), as the email link pages do since the foundation. It shows no email address, so a forwarded digest doesn't reveal it. The "Unsubscribe from the email" scenario now says the recipient chooses "Turn off digest", as the design's confirmation page requires.
- Any valid POST turns the digest off. The `List-Unsubscribe=One-Click` body is not required, since the page's own button posts JSON.

### Integration checks (group 6)
- All gates pass: 638 PHP tests (20 S3 backup tests skipped without `BACKUP_TEST_S3_ENDPOINT`), phpstan, 148 JS tests, the build, php-cs-fixer (outside `rss-test/`), `openspec validate add-email-digest --strict`. `openspec validate --specs --strict` is unchanged (only the existing `feed-favicons` warning).
- Scratch server with `MAIL_MAILER=log` and `DIGEST_ENABLED=true`: the Digest menu said "Add and confirm an email address in Account to receive digests." with the switch and the summary disabled until the contact email was confirmed, and suggested the browser's `Europe/Berlin`. A daily digest saved for the current hour (20:00 Berlin) was correctly not sent that day, since it was saved after the due time; with the save moved back to the morning, `rss:send-digests` queued it once (a second run queued nothing) and the log mail had the 3 new posts of the visible feeds (no hidden feed, nothing older than a day), `List-Unsubscribe` and `List-Unsubscribe-Post`, and the unsubscribe link on APP_URL. A changed user ID showed "This link is invalid."; the real link, opened without a session, turned the digest off with "Turn off digest", and a curl one-click POST without cookies or CSRF token turned it off again, while `PUT /settings/digest` without a token still got 419. The feeds' `last_accessed_at` stayed unchanged.
- Consequence to be aware of: someone who turns the digest on for the current hour gets the first digest at that hour the next day (next week for weekly).
