# Proposal

## Why

The Favorites menu offers two RSS feeds of the same starred posts: the public feed and a personal token feed at `/favorites?token=…`. Two feeds with different rules (plan, secrecy, regenerating) are hard to tell apart. The owner wants the personal feed gone and the public feed to be the only one.

## What Changes

- **BREAKING**: `GET /favorites?token=…` is removed and answers 404 (no redirect, no 410). Feed readers and automations that subscribed to it stop receiving items.
- **BREAKING**: Starter accounts, which have no public feed, no longer have any RSS feed. The public feed stays a Pro and Publisher feature.
- The Favorites menu loses the "Personal starred posts RSS feed" block: the URL, its Copy button and "Regenerate feed URL". On Starter it shows only the upgrade note.
- `POST /settings/account/feed-token` (regenerate) is removed.
- Every page no longer announces a feed in its HTML head (it carried the personal URL).
- The `users.feed_token` column and the token logic are dropped by a migration. The export and account-deletion rules no longer mention the token.
- The `RATE_LIMIT_FEED` setting is removed. The public feed keeps using `RATE_LIMIT_READ`.
- The public feed (`/<id>/favorites.xml`) keeps its content and rules; its requirements move to say what the removed token feed used to say (item format, thumbnails, live updates, only the owner's stars).
- README and `.env.example` drop the personal feed, the token and `RATE_LIMIT_FEED`.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `starred-feed`: the token feed and its token, discovery and per-token rules are removed; the content rules now describe the public feed.
- `favorites-page`: the menu has no personal feed block; labels and Starter wording follow.
- `authentication`: the Account menu requirement and the "Feed in the Favorites menu" scenario no longer mention the personal feed.
- `account-deletion`: the deleted account's feed URL scenario is about the public feed.
- `account-suspension`: the suspended account's feed scenario is about the public feed.
- `resource-limits`: no `/favorites` token limit and no `RATE_LIMIT_FEED`.
- `data-export`: no mention of the feed token, which no longer exists.

## Impact

- Code: `StarredFeedController`, the `/favorites` route and `throttle:feed`, `AccountController::regenerateFeedToken`, `User` (token generation, `$hidden`, `$fillable`), `FavoritesSettingsController` (`personal_feed_url`), `FavoritesSettings.vue`, `resources/views/app.blade.php` (alternate link), `config/limits.php`, `AppServiceProvider` (`feed` limiter), `.env.example`.
- Database: a migration drops `users.feed_token`; it cannot be restored (rollback creates new random tokens).
- Tests: remove or rewrite `StarredFeedTest`, the token cases in `AccountTest`, `AccountDeletionTest`, `SuspensionTest`, `RateLimitTest`, `UserTest`, `RouteProtectionTest`, `PostViewControllerTest`, `favoritesMenu.test.js`.
- Docs: README (feature list, Starred Posts RSS Feed, Favorites Page, kiosk, rate limits, Settings).
- Unchanged: the error-report redactor keeps redacting `token=` in `/favorites` URLs, so old URLs in referers stay masked.
