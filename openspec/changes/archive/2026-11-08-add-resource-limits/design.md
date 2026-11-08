# Design

## Context

- **Feeds:** after `add-per-user-data`, `user_feeds` maps users to the shared `feeds`, and `UpdateFeedsCommand` refreshes the feeds from `ConfiguredFeedProvider::allFollowed()`. Feeds without followers are no longer refreshed but stay in the database.
- **Pruning:**
  - `config('app.prune_posts_after_days')` reads `APP_PRUNE_POSTS_AFTER_DAYS` with the default `false`.
  - `PrunePostsCommand` runs daily with `-n` from `routes/console.php`, and returns early when nothing is configured.
  - `PostPruner::prune()` deletes old posts and their thumbnails.
- **Stars and share list:** `StarredPostController::store` and `import`, and `SharePostController::store` and `retry`, create rows with no count check. `GenerateShareTextJob` runs in the database queue (`queue:work --tries=3`).
- **Rate limits:** after `add-authentication`, only the login is throttled. After `add-security-headers`, `$request->ip()` is the real client IP behind trusted proxies.
- **Cache:** the default cache store is `file` unless configured otherwise. The web process and the queue worker run in the same container and share `storage/framework/cache`.

## Goals / Non-Goals

**Goals:**
- No single user can grow storage, queue load or AI usage without bound.
- Defaults that a homelab never notices, and that can be tightened for a hosted service with environment variables.
- Clear messages when a limit is hit, and no silent data loss.

**Non-Goals:**
- Plans, billing, per-user overrides, byte-based disk quotas and queue fairness.

## Decisions

### 1. Count quotas checked at the point of creation

`App\Limits\Quota` has one method per quota, e.g.:

```php
public function ensureCanAddFeeds(User $user, int $newTotal): void  // throws QuotaExceeded
public function ensureCanStar(User $user, int $adding = 1): void
public function ensureCanShare(User $user): void
public function ensureCanGenerate(User $user): void
```

`QuotaExceeded` renders as JSON 422 with `{"message": "...", "limit": "feeds"}` for the JSON endpoints, which is what the Vue pages already handle for validation errors.

Messages:
- "You can follow at most 300 feeds."
- "You can star at most 5000 posts. Unstar some to add more."
- "Your share list can hold at most 500 posts."
- "You have used today's 100 AI generations. Try again later."

- **Feeds:** `updateFeeds` replaces the whole list, so the check is on the new row count. Lowering the limit doesn't delete feeds. It only refuses saving more rows than allowed, and saving the same or fewer rows is still possible, so a user over the limit can reduce their list.
- **Stars:** `import` (browser stars from old versions) adds as many as fit and reports how many were skipped.

### 2. AI generations per 24 hours

Counted with Laravel's `RateLimiter` on the key `ai-gen:<user_id>`, with `LIMIT_AI_GENERATIONS_PER_DAY` attempts and a decay of 86,400 seconds. The check happens in `SharePostController::store` and `retry` before the job is queued:
- When the limit is reached, a new entry is still added to the share list, but in the failed state with the limit message and the Retry button. The user sees why, and can retry once the window has passed.
- `retry` is refused with the same message.

The job itself doesn't count again, so the queue's own `--tries=3` retries on transient errors don't use up the quota.

`RateLimiter::availableIn()` gives the time until the next slot. The share list shows "Next generation available in 3 h" when the limit is reached.

**Why `RateLimiter` and not a table:** the share list doesn't need an audit trail, and the cache is shared between the web process and the queue worker in the container. If the cache is cleared, the window resets. That's acceptable for a soft limit.

### 3. Request rate limits

Named limiters in `AppServiceProvider::boot()`:

```php
RateLimiter::for('read',  fn (Request $r) => Limit::perMinute(config('limits.rate.read'))->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('write', fn (Request $r) => Limit::perMinute(config('limits.rate.write'))->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('feed',  fn (Request $r) => Limit::perMinute(config('limits.rate.feed'))->by('feed:' . sha1((string) $r->query('token')) . ':' . $r->ip()));
```

In `routes/web.php`:
- GET routes in the `auth` group get `throttle:read`.
- POST, PUT and DELETE routes get `throttle:write`.
- `/favorites` gets `throttle:feed`.
- `/login` and the OIDC routes get `throttle:read`, on top of the per-username login throttle from `add-authentication`.

The `feed` key hashes the token so it doesn't end up in cache file names, and includes the IP so one leaked token used from many places is still bounded per source.

Laravel's `ThrottleRequests` returns 429 with `Retry-After`. `http.js` handles 429 by showing "Too many requests, try again in a moment." where it shows other request errors today. Inertia page visits that get 429 show the same text through a small error page.

### 4. Pruning on by default

`config/app.php`: `'prune_posts_after_days' => env('APP_PRUNE_POSTS_AFTER_DAYS', 90)`. `false`, `0` and an empty value still disable pruning, as `PrunePostsCommand` treats any falsy value. The comment block in `config/app.php` and the README are updated.

### 5. Cleanup of unfollowed feeds

- **New column:** `feeds.followers_lost_at` (nullable timestamp).
  - When saving a user's feed list removes the last follower of a feed, `followers_lost_at` is set to now.
  - When a feed gets a follower again, it is reset to `null`.
  - Both happen in the `updateFeeds` transaction from `add-per-user-data`, by comparing the feed IDs before and after.
- **`rss:prune-unfollowed-feeds`:** scheduled daily. It deletes feeds whose `followers_lost_at` is older than 7 days, together with their posts, the posts' thumbnails (through `PostPruner`'s thumbnail deletion) and the favicon file.

The 7-day grace keeps posts and favicons if a user removes and re-adds a feed by mistake.

## Risks / Trade-offs

- **Pruning default changes behaviour:** existing self-hosted installations will lose posts older than 90 days after updating. The README upgrade note says to set `APP_PRUNE_POSTS_AFTER_DAYS=false` to keep the old behaviour. Stars and share list entries are copies and stay.
- **Cache-based limits reset on cache clear:** acceptable for soft limits. A hosted service that needs strict accounting should add a table later (out of scope).
- **Shared NAT:** unauthenticated limits by IP can hit many users behind one NAT. That only affects the login page and `/favorites` without a session, and the defaults are generous.
- **File cache under load:** for a hosted service with many requests, the `file` cache store becomes a bottleneck for rate limiting. The README recommends `CACHE_STORE=database` or Redis for that case.
