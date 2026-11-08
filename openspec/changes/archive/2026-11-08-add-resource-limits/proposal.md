# Proposal

## Why

Nothing limits how much of the server a single user can use:

- A user can add any number of feeds. Each one is fetched every `APP_FEED_UPDATE_FREQUENCY` minutes, and its posts and thumbnails are stored.
- `APP_PRUNE_POSTS_AFTER_DAYS` defaults to `false`, so posts and thumbnails are never deleted and the SQLite file and `/app/storage` grow forever.
- Stars and share list entries have no upper bound.
- Each share list entry triggers an AI request. With a key the operator provides, or a user's own key on a shared queue, one user can flood the queue worker.
- No endpoint is rate-limited apart from the login (`add-authentication`), and that limit only works with correct client IPs (`add-security-headers`).

Feeds nobody follows any more (`add-per-user-data`) keep their posts until pruning, which by default never happens.

On a single-person homelab this is mostly theoretical. With several users, and certainly as a hosted service, one account can fill the disk, slow the queue for everyone, or run up AI costs.

## What Changes

- **Per-user quotas** (configurable, `0` = unlimited):

  | Variable | Default | Limits |
  |---|---|---|
  | `LIMIT_FEEDS_PER_USER` | 300 | Feeds in the user's list |
  | `LIMIT_STARRED_PER_USER` | 5000 | Starred posts |
  | `LIMIT_SHARED_PER_USER` | 500 | Share list entries |
  | `LIMIT_AI_GENERATIONS_PER_DAY` | 100 | AI generations and retries per user per 24 hours |

  When a quota is reached, the action is refused with a message that names the limit. Nothing already saved is removed.
- **Usage shown in the UI:**
  - The Feeds menu shows "42 of 300 feeds".
  - The share list shows "7 of 100 generations left today" when a generation limit is set.
  - A quota of `0` shows no count.
- **Request rate limits per user:**
  - 300 page and read requests per minute.
  - 60 changing requests (POST, PUT, DELETE) per minute.
  - 60 `/favorites` requests per minute per token.
  - Unauthenticated requests are limited per client IP.
  - Exceeding a limit returns 429 with `Retry-After`. The UI shows "Too many requests, try again in a moment."
  - All values are configurable with `RATE_LIMIT_READ`, `RATE_LIMIT_WRITE` and `RATE_LIMIT_FEED`.
- **Pruning on by default:** `APP_PRUNE_POSTS_AFTER_DAYS` defaults to `90`. Setting it to `false` still disables pruning. Starred posts and share list entries are copies and stay unaffected, as today.
- **Unfollowed feeds are cleaned up:** a daily job deletes feeds with no followers for more than 7 days, together with their posts, thumbnails and favicon.
- **README:** a "Limits" section with all variables, and recommended values for a hosted service.

## Capabilities

### New Capabilities
- `resource-limits`: per-user quotas, request rate limits, default pruning and the cleanup of unfollowed feeds.

## Out of Scope

- Billing, plans or different quotas per user. All users share the same limits.
- Disk quotas in bytes. The count limits plus the existing 1 MB image limit (`add-safe-http-client`) bound storage indirectly.
- Fair scheduling in the queue (per-user queues or priorities).
- Polite fetching towards feed hosts (conditional requests, backoff).

## Impact

- **New:**
  - `config/limits.php`.
  - `App\Limits\Quota` (count checks and messages).
  - Named rate limiters in `AppServiceProvider::boot()`.
  - `rss:prune-unfollowed-feeds` command, scheduled daily in `routes/console.php`.
  - A `followers_lost_at` column on `feeds`.
- **Changed:**
  - `SettingsController::updateFeeds` (feed count), `StarredPostController::store` and `import` (star count), `SharePostController::store` and `retry` (share count and generation limit), and `StarredFeedController` (token rate limit).
  - Route groups in `routes/web.php` (rate limit middleware).
  - `config/app.php` (pruning default).
  - `Settings.vue` and `Share.vue` (usage display and error messages).
- **Tests:** feature tests per quota and per rate limit, and a command test for the cleanup.
- **Behaviour change for self-hosters:** posts older than 90 days are now deleted unless `APP_PRUNE_POSTS_AFTER_DAYS=false` is set. The README upgrade note says so.
- **Depends on:** `add-per-user-data` (quotas per user, unfollowed feeds) and `add-security-headers` (correct client IPs for unauthenticated limits).
