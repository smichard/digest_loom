# Proposal

## Why

A new user lands on an empty screen and has to find feeds before the app shows any value. Three ready-made feeds make the first visit show real content at once and show what the app does, while staying ordinary feeds that the user can rename, tag, hide or delete.

## What Changes

- **Seeding on account creation.** When an account is created, which in this application is its first sign-in, local or OIDC, a queued job adds the installation's starter feeds to it and fetches them straight away. The sign-in itself is never delayed.
- **Once only.** A `feeds_seeded_at` marker on the user guarantees one seeding per account; deleting feeds never brings them back. The migration marks every existing account as already seeded, so nothing changes for them and no job runs for them.
- **Idempotent and plan-aware.** A repeated or concurrent job leaves each feed once, feeds the user already follows are skipped, and no more feeds are added than the plan allows (Starter allows exactly three, so all three fit).
- **Configurable.** `STARTER_FEEDS` (JSON list of `title`, `url`, optional `tags`) replaces the default list; unset keeps the defaults (Ars Technica, TechCrunch AI, MIT News Computers, each tagged `recommended`); empty means no seeding and no job.
- **Shared service.** The code that follows a feed (find or create the shared feed, create the user's entry at the next position) is extracted from `SettingsController::updateFeeds` into a small service that both the Feeds menu and the seeding job use.

Assumptions recorded, not asked: starter feeds get the tag `recommended` so users can filter or remove them as a group; existing accounts with no feeds are not seeded (the product owner's preference); there is no separate registration step in this application, so "first login" and "account created" are the same event for both authentication modes. A quick check on 2026-11-11 found all three default URLs answering 200 with an ordinary RSS content type.

Out of scope: an in-app "recommended feeds" picker during onboarding, per-topic starter sets, seeding existing accounts.

## Capabilities

### New Capabilities
- `starter-feeds`: seeding new accounts once with a configurable list of feeds, within the plan's limit, idempotently, with an immediate fetch.

### Modified Capabilities

None. The Feeds menu keeps its behavior; its saving logic is only moved into a shared service.

## Impact

- Data: `users.feeds_seeded_at` (nullable timestamp), with the migration setting it for all existing users.
- Backend: `config/starter_feeds.php` (`STARTER_FEEDS`), `App\Feeds\StarterFeeds` (parse and validate the list), `App\Feeds\UserFeeds` (follow a feed, extracted from `SettingsController`), `SeedStarterFeedsJob`, a `created` hook on `User`, tests for both sign-in methods.
- Operations: one optional environment variable; no new secrets. The README documents it.
- Behavior to note: on the Starter plan the seeded feeds use the whole allowance of three, so a user must delete one to add their own.
