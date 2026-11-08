# Tasks

## 1. Configuration

- [x] 1.1 Add `config/limits.php` with the quotas and rate limits from the proposal, read from `LIMIT_*` and `RATE_LIMIT_*`. Add the variables commented to `.env.example`.
- [x] 1.2 Change the pruning default to 90 in `config/app.php` and update its comment (design decision 4).

  Verify: `PrunePostsCommandTest` covers the default (a post 100 days old is pruned) and `false` (nothing pruned).

## 2. Quotas

- [x] 2.1 Add `App\Limits\Quota` and the `QuotaExceeded` exception with JSON rendering (decision 1).
- [x] 2.2 Feed quota in `SettingsController::updateFeeds`, and "N of M feeds" in the Feeds menu props and `Settings.vue`.
- [x] 2.3 Star quota in `StarredPostController::store` and `import`. `import` reports how many were skipped.
- [x] 2.4 Share quota in `SharePostController::store`.

  Verify for 2.2 to 2.4: feature tests cover every scenario of "Per-user quotas" and "Usage is visible". A second user is unaffected by the first user's counts.

## 3. AI generations

- [x] 3.1 Generation limit with `RateLimiter` in `SharePostController::store` and `retry` (decision 2). Over the limit, the entry is created as failed with the message, and `retry` is refused. The share view props carry "left today" and "next available in".

  Verify:
  - `SharePostControllerTest` covers both "AI generations per day" scenarios.
  - `Http::assertNothingSent()` holds for the refused generation.
  - A job that fails transiently and is retried by the queue counts once.
- [x] 3.2 `Share.vue` shows the remaining generations and the wait time.

## 4. Rate limits

- [x] 4.1 Named limiters `read`, `write` and `feed` in `AppServiceProvider::boot()`, and the `throttle:*` middleware on the route groups (decision 3).
- [x] 4.2 Handle 429 in `http.js` and for Inertia visits with the message from the spec.

  Verify: feature tests cover "Write flood", "Feed reader polling too fast", and an unauthenticated `/login` flood limited by IP (using `TRUSTED_PROXIES` from `add-security-headers` to set the client IP). The `Retry-After` header is present.

## 5. Unfollowed feeds

- [x] 5.1 Migration adding `feeds.followers_lost_at`. Set and reset it in the `updateFeeds` transaction (decision 5).
- [x] 5.2 Add the `rss:prune-unfollowed-feeds` command, scheduled daily in `routes/console.php`. It deletes the posts, thumbnails and favicon file.

  Verify: a command test covers both "Unfollowed feeds are removed" scenarios with `Carbon::setTestNow()`, and checks that the files under `storage/app/public/thumbs/<feed_id>/` and `favicons/<feed_id>.*` are deleted.

## 6. Documentation

- [x] 6.1 README:
  - A new "Limits" section with every variable and default.
  - Recommended values for a hosted service, e.g. 100 feeds, 1000 stars, 100 shares, 20 generations, and `CACHE_STORE=database` or Redis.
  - An upgrade note about the pruning default.
- [x] 6.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
