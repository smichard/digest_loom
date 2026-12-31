# Proposal

## Why

A feed is fetched only when it is outdated (older than `APP_FEED_UPDATE_FREQUENCY`, 60 minutes by default) and a posts page is loaded, or by the scheduled update. A reader who knows a new article is out, or who has just fixed a broken feed URL, has to wait for that interval. Pull request #3 by jamesread (23 October 2026) proposed a "refresh now" button for each feed. It was written against the single-user app and no longer fits: routes now require a signed-in user and carry rate limits, the feed provider is per user, the feed card uses Lucide icons and design tokens, and the card's polling waits for `outdated` to turn false, which a feed that is not outdated already is, so the card would report "Reloaded" before any fetch ran.

## What Changes

- Each feed card in the sidebar and the flip drawer gets a refresh button that starts a fetch of that feed straight away, even when it is not outdated.
- A new `POST /feed` request, for signed-in users only and counted against the rate limit for changes, starts the fetch. Only feeds the user follows can be refreshed; any other URL gets 404.
- A refresh is skipped, without an error, when the feed was fetched less than a minute ago or a fetch of it is already queued or running. Feeds are shared between accounts, so this keeps repeated clicks from several readers from hitting the publisher's site.
- The card shows the existing "Reloading feed..." state while the fetch runs and "Reloaded, refresh to show changes" once the feed's last fetch time has moved past the click, not when `outdated` turns false.
- The feed data sent to the browser gains the time of the last fetch, so the card can tell that its fetch has finished.
- The re-implementation credits jamesread as co-author of the original pull request.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `feed-refresh`: adds on-demand refresh of a single followed feed, its one-minute cooldown and its progress and completion states on the feed card.

## Impact

- `app/Http/Controllers/FeedController.php` (new `refresh` action), `app/Config/ConfiguredFeed.php` (cooldown check, last fetch time in the JSON), `routes/web.php` (route in the signed-in `throttle:write` group).
- `resources/js/Parts/Feed.vue` (button and completion check).
- Tests: `tests/Feature/FeedControllerTest.php`, `tests/Feature/Auth/RouteProtectionTest.php`, a JS test for the completion check.
- No new dependency, no migration, no new setting. `RefreshFeedJob` stays as it is; its uniqueness per feed already prevents a second queued fetch.
- Pull request #3 can be closed once this change is merged, with a link to the commit.
