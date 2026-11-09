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
