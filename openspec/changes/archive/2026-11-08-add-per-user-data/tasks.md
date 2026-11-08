# Tasks

## 1. Schema

- [x] 1.1 Migration for `user_feeds` (design decision 1), plus a `UserFeed` model with `user()` and `feed()` relations, and `User::feeds()`.
- [x] 1.2 Blank-setup migrations (decision 9): recreate `starred_posts`, `shared_posts` and `settings` with `user_id` and the new unique keys, and clear `storage/app/public/starred/`. Add `User::starredPosts()`, `User::sharedPosts()` and `User::settings()`.

  Verify: `php artisan migrate:fresh` and `migrate:rollback` both run, and a migration test asserts the new unique indexes.
- [x] 1.3 Model factories for `User` and `UserFeed`, used by the tests below.

## 2. Feeds per user

- [x] 2.1 Rewrite `ConfiguredFeedProvider` with `forUser()` and `allFollowed()`, and replace the singleton binding (decision 2). Remove `loadFromConfig()` and `loadFromString()`.

  Verify: `ConfiguredFeedTest` and `PostProviderTest` build feeds through factories. A test shows two users with the same URL get one `feeds` row and their own names, colours and tags. `/f/{feed}` and `/t/{tag}` for a feed the user doesn't follow behave as "not found".
- [x] 2.2 `UpdateFeedsCommand` uses `allFollowed()`, and `RefreshFeedJob` gets the site from the oldest non-empty `user_feeds.site` (decision 3).

  Verify: a command test with one followed and one unfollowed feed dispatches a refresh only for the followed one.
- [x] 2.3 Remove `RssConfig`, `tests/Unit/RssConfigTest.php`, `config('app.config_file')` and `APP_CONFIG_FILE` from `.env.example` and `docker/.env.container`, and the `feeds.txt` line from `docker/run.sh`.

  Verify: `grep -rn "config_file\|feeds.txt\|RssConfig" app config docker tests` returns nothing.

## 3. Settings per user

- [x] 3.1 Make `AppSettings` user-scoped (decision 5) and bind it per request.

  Verify: `AppSettingsTest` covers the "Different themes" scenario and shows that two users' AI keys are independent. The `bind-api-key-to-endpoint` tests still pass per user.
- [x] 3.2 Feeds menu (decision 7): `feedRows()` and `updateFeeds` work on `user_feeds`, and `Settings.vue` gets the colour field and the "Hidden" checkbox. Remove the file-related notes.

  - Titles no longer reject `[` and `]`, since the colour is no longer written into the title as `Name[#colour]`.

  Verify: `SettingsControllerTest` covers:
  - "Feeds are stored per user" (including tag order) and "Colour and hidden flag are editable", with an invalid colour giving a 422 and nothing saved.
  - The scenarios of "Feeds menu lists the user's feeds as rows", and the MODIFIED scenarios of "Feed rows can be added and removed" and "Feed rows are validated before saving".

  In a browser, colour and hidden round-trip after a reload.

## 4. Stars, share list, starred feed

- [x] 4.1 Scope `PostViewController` (`starredUrls`, `sharedUrls`, starred view), `StarredPostController` (store, destroy, import) and the starred thumbnail file names to the user (decision 4).
- [x] 4.2 Scope `SharePostController` to the user. `POST /share` only accepts the user's own stars.
- [x] 4.3 `GenerateShareTextJob` takes the `SharedPost` ID, and `ShareTextGenerator` uses the owner's `AppSettings` (decision 6).
- [x] 4.4 `StarredFeedController` returns only the token owner's stars.

  Verify for 4.1 to 4.4:
  - Each of `StarredPostControllerTest`, `SharePostControllerTest`, `StarredFeedTest`, `PostViewControllerTest` and `GenerateShareTextJobTest` has a two-user isolation case matching the scenarios in `user-data`, `starred-posts`, `starred-feed` and `share-list`.
  - `grep -rnE "(StarredPost|SharedPost|Setting)::query\(\)" app` shows no unscoped use outside the models and migrations.

## 5. Empty start and docs

- [x] 5.1 Empty state in the posts views (decision 8).

  Verify: a feature test for a user without feeds finds "No feeds yet." and the link to `/settings/feeds`.
- [x] 5.2 README:
  - Replace "Feed Configuration" with the Feeds menu description, and drop the file format and `APP_CONFIG_FILE`.
  - Update "Features", "About this Fork", "Settings", "Starred Posts" and "Share List" to say data is per user.
  - Add an upgrade note: stars, share list, settings and `feeds.txt` are not carried over, so note the feed URLs and copy share texts before updating.
- [x] 5.3 In a browser at a scratch port, with two users (local and OIDC):
  - Different feeds per user, both following one URL.
  - Stars, share list, theme and AI settings don't cross over.
  - Each `/favorites?token=` URL shows only its owner's stars.
- [x] 5.4 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
- [x] 5.5 After archiving, rewrite the `## Purpose` of `openspec/specs/feed-config/spec.md` directly. It still describes `feeds.txt`, and a delta can't replace an existing Purpose. Suggested: "Defines how each user manages their feed list in the settings page, including names, tags, colours, picture origins and the hidden flag."

  Verify: `openspec validate feed-config --type spec --strict` passes.
