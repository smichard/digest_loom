# Design

## Context

- Feed cards (`resources/js/Parts/Feed.vue`) are shown by `SidebarLists.vue` in the sidebar and the flip drawer. When a posts page finds a feed outdated, the server queues a fetch and sends the feed with `reloading: true`. The card then polls `GET /feed?url=…` every 3 s until `outdated` is false and offers "Reloaded, refresh to show changes".
- `GET /feed` (`FeedController::get`) receives `ConfiguredFeedProvider` as a method argument. The container builds it with `ConfiguredFeedProvider::forUser()` for the signed-in user, so it only knows the feeds that user follows. That is what keeps one account from reading another's feed settings (see `AccountDeletionTest`).
- `ConfiguredFeed::startReloading()` dispatches `RefreshFeedJob`, which implements `ShouldBeUnique` keyed by feed ID: while a fetch of a feed is queued or running, another dispatch is dropped. The job sets `last_fetched_at` when it finishes, whether the fetch succeeded or failed.
- Feeds are shared: one `feeds` row serves every account that follows the URL.
- `resources/js/http.js` has `requestJson()` (CSRF and JSON) and turns a 429 into `TOO_MANY_REQUESTS`.

## Goals / Non-Goals

**Goals:**
- Reuse the queue job and the card's polling; add no new server state.
- Make the "Reloaded" state honest for feeds that are not outdated.

**Non-Goals:**
- Refreshing every feed at once, or refreshing from the settings feed list or the MCP server.
- Changing the automatic refresh on page load or the scheduled update.
- A configurable cooldown.

## Decisions

### Completion is detected by the last fetch time, not by `outdated`
The feed JSON gains `fetched_at` (the feed's `last_fetched_at`). The `POST /feed` response carries the value from before the fetch. The card keeps it and polls `GET /feed` until `fetched_at` is larger, then shows "Reloaded, refresh to show changes".
- Alternative: keep waiting for `outdated` to turn false, as the PR did. That is wrong for this feature: a feed that isn't outdated is "done" at once.
- Alternative: track job status (queued, running, finished) on the server. That adds a column or cache entries for something the existing timestamp already tells.
- The automatic reload of outdated feeds on page load keeps using `outdated`; it is not touched.

### Polling stops after two minutes
40 polls at the existing 3 s interval. If the fetch hasn't finished by then (queue worker down, slow host), the card drops "Reloading feed..." and re-enables the button. That's at most 40 reads per click, far below `RATE_LIMIT_READ`.

### The cooldown is checked on the server, the uniqueness lock covers running fetches
`ConfiguredFeed` gets a check for "fetched within the last 60 seconds". `refresh` skips the dispatch in that case and returns the feed with `reloading: false`. Otherwise it calls `startReloading()`. If a fetch is already queued, the unique job drops the new dispatch. The response still says `reloading: true`, which is correct, because a fetch is on its way and the card waits for it. The 60 seconds are a constant: one account can't push a shared feed's fetch rate above one per minute, and one per minute is quick enough for a reader who wants to check a new post.
- Alternative: only a client-side cooldown. It doesn't hold across tabs or accounts, so it can't protect the publisher's site.

### `POST /feed` in the signed-in `throttle:write` group, with the per-user provider
The action takes `ConfiguredFeedProvider` as a method argument like `get` does, validates `url` as a required string, and answers 404 when the provider doesn't know the URL. Placing the route next to the other changing requests gives it auth, `auth.session`, suspension checks and the write limit without any new middleware. `RouteProtectionTest` gets the route, so a later move out of the group fails a test.
- Alternative: `POST /feeds/refresh` or a route keyed by feed ID. `/feed?url=` is how the card already addresses a feed, and the browser never sees feed IDs.

### Button on the card's title line
A `<button type="button">` after the feed name and the hidden marker, with the Lucide `RefreshCw` icon that `Feed.vue` already imports, `aria-label="Refresh <name> now"`, `title="Refresh now"`, the `text-muted hover:text-ink` tokens and `disabled` while reloading. `@click.stop.prevent`, so it doesn't follow the feed link. A 429 or other error shows `outcome()`'s message in the card's status line, where "Reloading feed..." appears.

### Credit for the original pull request
The implementation commit carries `Co-authored-by: jamesread <contact@jread.com>`, the author line of the PR commit `9191ef6`, and its body refers to pull request #3.

## Risks / Trade-offs

- [One reader's refresh fetches the feed for everyone who follows it] → That's harmless and even useful. The cooldown keeps it to one fetch per minute.
- [A fetch that started before the click finishes after it and is reported as this click's result] → The posts are fresh either way, which is what the reader wanted.
- [The card waits up to two minutes when the worker is down] → It then returns to normal. Worker health is covered by the existing health checks.

## Migration Plan

No migration or setting. Deploy as usual. To roll back, revert the commit. The old card ignores the extra `fetched_at` field.
