# Tasks

## 1. Data and configuration

- [ ] 1.1 Add the migration for `users.feeds_seeded_at` that marks every existing user as seeded; verify: a migration test with two existing users and no job queued, and a user created afterwards having a null marker
- [ ] 1.2 Add `config/starter_feeds.php` (`STARTER_FEEDS`: unset gives the three defaults, empty string or `[]` gives none, otherwise JSON) and `App\Feeds\StarterFeeds::list()` validating entries and logging bad ones; verify: unit tests for the defaults and their order and `recommended` tag, an empty value, a replaced list with tags, invalid JSON giving none with a log line, a `javascript:` entry skipped, a missing tags field defaulting to `recommended`

## 2. Shared feed-following service

- [ ] 2.1 Extract the find-or-create of the shared `Feed` and the creation of the `user_feeds` row into `App\Feeds\UserFeeds::follow()` (skips a URL already followed, next `position`, clears `followers_lost_at`) and use the same find-or-create in `SettingsController::updateFeeds` without changing its behavior; verify: the existing Feeds menu and quota tests pass unchanged, plus unit tests for follow, an already followed URL skipped and positions appended

## 3. Seeding

- [ ] 3.1 Add `SeedStarterFeedsJob` (lock the user row, return when `feeds_seeded_at` is set, set it, add the first N starter feeds within `Quota::limitFor`, dispatch `RefreshFeedJob` for never-fetched feeds after commit) and the `User::created` hook that dispatches it after commit only when the list is non-empty; verify: feature tests that a first OIDC sign-in and a first local sign-in each end with the default feeds, the marker set, the fetch jobs queued and the sign-in response unaffected
- [ ] 3.2 Cover the rules; verify: tests for delete-then-sign-in-again adding nothing, existing accounts untouched with no job queued, the job run twice (and a second concurrent run) leaving each feed once, a URL the user already follows skipped, a limit of 2 adding the first two and an unlimited plan adding all, an empty list queueing no job, another user already following a URL sharing the same feed row, an unreachable starter feed leaving the others and the account working with its error in the feed status

## 4. Docs and verification

- [ ] 4.1 Document `STARTER_FEEDS` (format, defaults, empty meaning none, the `recommended` tag, the plan limit effect) in the README and `.env.example`; verify: the README example parses with `StarterFeeds::list()` in a test
- [ ] 4.2 Check that the app's own fetcher (`SafeHttp` User-Agent and outbound rules) gets the three default feeds; verify: `rss:test-feed` or an equivalent command run on each URL returns posts and no block, noted in a bead comment
- [ ] 4.3 Run `php artisan test` (only the known local-env failures), `./vendor/bin/phpstan analyse --memory-limit=1G`, `npm test`, `npm run build`; verify: all clean
- [ ] 4.4 Check with fresh accounts against the local container, once through OIDC (Keycloak) and once as the local account: sign in, see the three feeds and their first posts, delete one, sign out and in again; verify: feeds appear within moments, the sign-in is as fast as before, a deleted feed does not return, an existing account is unchanged

## Workflow follow-up

- Follow-up candidates: an in-app "Recommended feeds" picker during onboarding, per-topic starter sets.
