# Proposal

## Why

After `add-authentication`, everyone who can sign in still shares one feed list, one set of stars, one share list and one AI key. People in the same household or team follow different sources, write LinkedIn posts in their own voice and pay for their own AI usage. Each user should have their own reader inside the same installation.

## What Changes

- **Everything belongs to a user:** feeds, starred posts, the `/favorites` feed, the share list, AI settings (provider, endpoint, model, key, instructions) and the general settings (theme, dark background, auto-advance). Nothing is shared between users. There are no installation-wide settings in the UI, and therefore no admin role.
- **Feeds in the database instead of `feeds.txt`:** each user manages their feeds under Settings → Feeds. A row has title, tags, URL, picture origin (`site=`), colour and hidden flag. Colour and hidden become editable in the UI, because there is no file to edit them in any more.
  - `feeds.txt`, `APP_CONFIG_FILE` and the plain-text parser are removed. There is no import or export.
- **Fetching stays shared:** a feed URL that several users follow is fetched once. Posts are stored once per feed and shown to every user who follows it, with that user's name, colour and tags.
- **New users start empty:** a new account sees an empty timeline with a pointer to Settings → Feeds.
- **Environment defaults stay:** `APP_THEME` and `APP_DARK_BACKGROUND` remain defaults for users who haven't saved their own value.
- **Blank setup:** existing stars, share list, settings and `feeds.txt` are not carried over. The migrations recreate the affected tables.
- **README:** the feed configuration section describes the Feeds menu instead of the file format. The fork notes and Limitations say that data is per user.

## Capabilities

### New Capabilities
- `user-data`: ownership of all data by the signed-in user, isolation between users, shared fetching of feed URLs, and the empty start for new users.

### Modified Capabilities
- `feed-config`: feeds are stored per user in the database and edited only in the UI, including colour and hidden. The feeds file is removed.
- `starred-posts`: stars are per user.
- `starred-feed`: `/favorites?token=…` returns the token owner's stars.
- `share-list`: the share list, and its generation with the owner's AI settings, are per user.
- `app-settings`: general and AI settings are saved per user.

## Out of Scope

- Sharing feeds, stars or share lists between users.
- Import or export of feeds (OPML or the old text format).
- Deleting users or their data from the UI.
- Per-user `site=` favicons for the same feed URL (see design, Risks).
- Migrating data from installations before this change.

## Impact

- **Database:**
  - New `user_feeds` table.
  - `starred_posts`, `shared_posts` and `settings` are recreated with `user_id`.
  - `feeds` and `posts` stay as they are.
- **Backend:**
  - `ConfiguredFeedProvider` loads from `user_feeds` for a given user, instead of being a singleton loaded from the file.
  - `RssConfig` and its test are removed.
  - `AppSettings` becomes user-scoped.
  - `PostViewController`, `SettingsController`, `StarredPostController`, `SharePostController`, `StarredFeedController`, `GenerateShareTextJob` and `UpdateFeedsCommand` read and write through the owning user.
- **Docker:** `run.sh` no longer touches `/app/storage/feeds.txt`. `APP_CONFIG_FILE` is removed from `docker/.env.container`.
- **Tests:** tests that build feeds from a config string (`PostProviderTest`, `ConfiguredFeedTest`, `SettingsControllerTest`, `RssConfigTest`) switch to `user_feeds` factories. Every feature test gets an isolation case.
- **BREAKING:** existing stars, share list, settings and `feeds.txt` are dropped on upgrade.
- **Depends on:** `add-authentication`. `bind-api-key-to-endpoint` should be applied first, so the per-user AI settings inherit it.
