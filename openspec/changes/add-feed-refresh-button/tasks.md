# Tasks

## 1. Server: refresh request

- [ ] 1.1 Add failing tests to `tests/Feature/FeedControllerTest.php` (signed in through `actingAsUser()`, `Queue::fake()`): `POST /feed` for a followed feed fetched 10 minutes ago pushes `RefreshFeedJob` and returns the feed with `reloading: true` and `fetched_at`; a feed fetched 20 seconds ago pushes nothing and returns `reloading: false`; the URL of a feed only another account follows gets 404 and pushes nothing; a missing `url` gets 422. Verify: the new tests fail.
- [ ] 1.2 Add `fetched_at` (the feed's `last_fetched_at`) to `ConfiguredFeed::jsonSerialize()` and a "fetched within the last 60 seconds" check to `ConfiguredFeed`. Verify: the existing `test_get_feed` still passes and a new assertion sees `fetched_at` in `GET /feed`.
- [ ] 1.3 Add `FeedController::refresh(Request, ConfiguredFeedProvider)` (404 for an unknown URL, skip within the cooldown, otherwise `startReloading()`) and `Route::post('/feed', …)` in the signed-in `throttle:write` group of `routes/web.php`. Verify: the tests from 1.1 pass.
- [ ] 1.4 Add `'feed refresh' => ['POST', '/feed']` to the protected routes in `tests/Feature/Auth/RouteProtectionTest.php`. Verify: the test passes and answers 401 without a session.

## 2. Feed card: button and progress

- [ ] 2.1 Move the card's polling decision into a small exported helper (for example in `resources/js/util.js`: keep polling while `fetched_at` is not larger than the value at the click and fewer than 40 polls were made), and add tests in `tests/js/` for: still waiting, finished, and given up after 40 polls. Verify: `npm test` passes with the new cases.
- [ ] 2.2 Add the refresh button to `resources/js/Parts/Feed.vue` (Lucide `RefreshCw`, `aria-label="Refresh <name> now"`, `title="Refresh now"`, `text-muted hover:text-ink`, disabled while reloading, `@click.stop.prevent`). It posts with `requestJson('POST', 'feed', {url})`, uses the helper from 2.1 for its own refresh, shows `outcome()`'s message on an error, and leaves the automatic reload on page load as it is. Verify: in the running app, clicking the button on a fresh feed shows "Reloading feed...", then "Reloaded, refresh to show changes" only after the fetch ran; a second click within a minute starts no fetch (worker log); the feed link is not followed.
- [ ] 2.3 Document the button in `README.md`: a line in the feature lists near "Failing feed marker", and a sentence next to `APP_FEED_UPDATE_FREQUENCY` saying a feed can be refreshed now from its card, at most once a minute. Verify: the README mentions the button and the one-minute limit.

## 3. Verification

- [ ] 3.1 Run `vendor/bin/phpunit`, `vendor/bin/phpstan analyse` and `npm test`. Verify: all pass.
- [ ] 3.2 Check the card on a phone-width and a desktop-width viewport, in light and dark themes. Verify: the button sits on the title line, doesn't wrap the name, and has a visible focus ring.
- [ ] 3.3 Commit as `feat(feeds): add a button to refresh a feed now`, with a body that refers to pull request #3 and the footer `Co-authored-by: jamesread <contact@jread.com>`. Verify: `git log -1` shows the trailer.

## Workflow follow-up

- Close pull request #3 with a link to the commit once it is on GitHub.
- Archive the change after review.
