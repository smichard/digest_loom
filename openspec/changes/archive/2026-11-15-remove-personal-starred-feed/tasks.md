# Tasks

## 1. Remove the token feed and its token

- [x] 1.1 Delete `StarredFeedController`, the `/favorites` route with `throttle:feed`, `AccountController::regenerateFeedToken` with its `POST /settings/account/feed-token` route, the `feed` limiter in `AppServiceProvider`, `RATE_LIMIT_FEED` in `config/limits.php` and `.env.example`, and the head alternate link in `resources/views/app.blade.php`; verify `grep -rnE "favorites\?token|StarredFeedController|RATE_LIMIT_FEED|feed-token" app routes resources config .env.example` is empty and `GET /favorites?token=x` answers 404
- [x] 1.2 Add a migration that drops `users.feed_token` (`down()` re-adds a unique 40-character column filled with fresh tokens) and remove the token from `User` (`$fillable`, `$hidden`, `@property`, creating hook, `newFeedToken`); verify the migration runs up and down on SQLite and `grep -rn feed_token app database/factories` shows only the migration files
- [x] 1.3 Remove `personal_feed_url` from `FavoritesSettingsController` and the "Personal starred posts RSS feed" block, its copy/regenerate code and texts from `FavoritesSettings.vue`, so Starter shows only the upgrade note; verify the Favorites menu in the browser on Pro and on Starter
- [x] 1.4 Remove or rewrite the tests of the token feed (`StarredFeedTest` moves its item, thumbnail and live-update cases to the public feed, the rest goes), and the token cases in `AccountTest`, `AccountDeletionTest`, `SuspensionTest`, `RateLimitTest`, `UserTest`, `RouteProtectionTest`, `PostViewControllerTest`, `DataExportTest` and `tests/js/favoritesMenu.test.js`; add a test that `/favorites` and `/favorites?token=…` answer 404 even for a former token; verify `php artisan test` and the JS tests pass

## 2. Docs and specs

- [x] 2.1 Update `README.md`: the feature list, "Starred Posts RSS Feed" (now describes the public feed and the plan limit), "Favorites Page" (drop "Two feeds" and token wording), the kiosk and authentication notes, the Settings Favorites bullet, the rate-limit table, and add an upgrade note that old `/favorites?token=…` URLs return 404 and Starter has no feed; verify `grep -nE "favorites\?token|feed token|RATE_LIMIT_FEED|Regenerate feed URL" README.md` is empty
- [x] 2.2 Run a final repo-wide check for `feed_token`, `favorites?token` and "Personal starred"; verify only the migrations, the redactor and its tests remain, then `openspec validate remove-personal-starred-feed --strict` passes
