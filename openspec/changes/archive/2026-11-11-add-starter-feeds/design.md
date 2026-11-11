# Design

## Context

Accounts are created at the first sign-in: `OidcController::callback` does `firstOrNew` and saves, `LoginController::login` does `firstOrCreate` for the local account; there is no registration page. Feeds are shared rows (`feeds`: url, fetch state) followed through `user_feeds` (name, tags, colour, hidden, site, position). There is no "add feed" service: `SettingsController::updateFeeds` validates the whole list, replaces the user's rows and creates `Feed` rows as needed with `last_fetched_at = 0`; `Quota::ensureCanSaveFeeds` enforces the plan's limit (`LIMIT_FEEDS_PER_USER`, `PLAN_FREE_FEEDS` default 3). Fetching is done by `RefreshFeedJob` (unique per feed), which records `last_fetch_error` for the existing feed status, and by the scheduled update. Tags are required on every feed. Outbound fetches go through `SafeHttp`.

## Goals / Non-Goals

**Goals:** a one-time, background, idempotent seeding that reuses the feed-following logic, configurable per installation, with no effect on existing accounts or sign-in speed.

**Non-Goals:** onboarding UI, topic sets, seeding existing accounts.

## Decisions

1. **Hook on user creation, not on sign-in.** `User::created` dispatches `SeedStarterFeedsJob` after the transaction commits, and only when the starter list is non-empty (so an empty list queues nothing). Both sign-in methods create the user through Eloquent, so one hook covers both and the request path only enqueues. Alternative: a login event listener. Rejected: it would run on every login and need its own once-only check on a hot path.
2. **`users.feeds_seeded_at` is the once-only guard.** The job runs in a transaction with `lockForUpdate` on the user row: if the column is set it returns, otherwise it sets it first, then adds the feeds. Setting the marker before adding means a crash mid-way leaves the account marked (at most a partly seeded list) instead of seeding twice; the feed step is itself idempotent (decision 3), so a queue retry cannot duplicate. The migration adds the column and sets it to the migration time for every existing user, which is how "existing accounts are not changed" is implemented, with no job queued for them. Alternative: derive "new" from `created_at`. Rejected: fragile around the deploy time.
3. **Idempotent adding through a shared service.** `App\Feeds\UserFeeds::follow(User, title, url, tags)` finds or creates the shared `Feed` (`last_fetched_at` 0, clearing `followers_lost_at`), skips a URL the user already follows, and creates the `user_feeds` row at the next `position`. `SettingsController::updateFeeds` is changed only to use the same find-or-create helper for the `Feed` row; its replace-the-list behavior and validation stay as they are. Alternative: a parallel import path. Rejected by the story and by the risk of drift.
4. **Plan limit.** The job reads the limit with `Quota::limitFor($user, 'feeds')` (0 = unlimited), subtracts the feeds the user already follows, and adds the first N starter feeds in the configured order. Seeded feeds count toward the limit like any other, so a Starter user is at 3 of 3 and must delete one to add their own (documented).
5. **Fetch immediately.** For each feed the job created or found never fetched, it dispatches `RefreshFeedJob` after the transaction commits; the job is already unique per feed, so a second user seeding the same URL at the same time does not fetch twice. A failing feed records its error in `last_fetch_error` and is retried by the normal refresh, so nothing special is needed for unreachable feeds and nothing throws into the seeding job.
6. **Configuration.** `config/starter_feeds.php` reads `STARTER_FEEDS`: not set returns the default list; set to an empty string or `[]` returns none; anything else is parsed as JSON. `App\Feeds\StarterFeeds::list()` validates each entry (title 1-250, `http`/`https` URL without whitespace up to 250, tags default `["recommended"]`, tag rules as in the Feeds menu), skips bad entries with a log line, and returns an empty list with a log line for invalid JSON. Distinguishing "not set" from "empty" uses `env()` returning null versus an empty string. Alternative: a delimiter format. Rejected: titles and tags make JSON clearer and validation simpler.
7. **Default tags.** `recommended` on every default feed, so users can find them as a group (`#recommended`) and delete them together. Topic tags per feed were considered and left to the operator's list.
8. **Spike result.** The three default URLs answer 200 with RSS content types from a plain client on 2026-11-11. A task repeats the check with the app's own `SafeHttp` fetcher (its User-Agent and outbound rules) before release, since a publisher can block a specific agent.

## Risks / Trade-offs

- [On Starter the seeded feeds use the whole three-feed allowance] → Documented; it follows the plan rules, and the user can delete any of them. A raised allowance is a billing decision, not part of this change.
- [A publisher blocks the fetcher's User-Agent] → The error shows in the feed status as for any feed; the pre-release check and the configurable list are the remedies.
- [The user edits the feed list before the job runs] → The job skips URLs already followed and appends the rest at the end; `updateFeeds` replaces the list as it always did.
- [Marker set but the job dies before adding] → The account has fewer starter feeds, never duplicates; the user can add feeds as usual.

## Migration Plan

One migration adds `feeds_seeded_at` and marks all existing users. Release in the usual order (migrate, worker, web). Operators who want no seeding set `STARTER_FEEDS=""` before or with the release. Rollback: redeploy the previous image; the column is harmless.
