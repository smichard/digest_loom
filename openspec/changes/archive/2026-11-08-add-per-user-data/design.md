# Design

## Context

- **Feeds:**
  - `feeds` holds one row per feed URL, with fetch state and favicon.
  - `posts` belong to a `feed_id`.
  - `ConfiguredFeedProvider` is registered as a singleton in `AppServiceProvider`. It reads `feeds.txt` through `RssConfig`, creates missing `feeds` rows, and wraps each one in a `ConfiguredFeed` with name, colour, tags, hidden flag and site.
  - `ConfiguredFeedList` gives `PostProvider` the feed IDs to query.
  - `UpdateFeedsCommand` calls `getAll()->reloadOutdatedFeeds()` every five minutes.
- **Settings:** `SettingsController::feedRows()` and `writeConfigFile()` read and write the file. Colour and hidden are not editable, only kept.
- **Stars and share list:**
  - `starred_posts` and `shared_posts` have a unique `url`, and all queries are unscoped.
  - `GenerateShareTextJob` finds its row by `url` and status.
- **AppSettings:** a key/value store in `settings` with the key as primary key. It resolves saved value → environment config → default.
- **Static files:** Caddy serves `/app/public`, including the `storage` link with thumbnails, favicons and starred thumbnails, without Laravel.
- **After `add-authentication`:** a `users` table with `feed_token` exists, every route except the listed exceptions requires a user, and `/favorites?token=` resolves a user.

## Goals / Non-Goals

**Goals:**
- Complete isolation: no user can see or change another user's feeds, stars, share list or settings.
- One fetch per feed URL, regardless of how many users follow it.
- Keep the existing posts views, deduplication, time filter and flip view working on the user's own feed set.

**Non-Goals:**
- Sharing between users, import or export, user deletion, and data migration from before this change.

## Decisions

### 1. `user_feeds` overlays the shared `feeds`

```
user_feeds
  id
  user_id   -> users.id, cascade on delete
  feed_id   -> feeds.id
  name      string(250)
  color     string(50), default ''
  tags      json (ordered list, without '#')
  hidden    boolean, default false
  site      string(250), default ''
  position  integer          -- order in the Feeds menu and sidebar
  timestamps
  unique (user_id, feed_id)
```

Saving the Feeds menu replaces the user's rows in one transaction. For each URL, a `feeds` row is found or created, as `getConfiguredFeeds()` does today. `ConfiguredFeed` keeps its shape. It is built from a `user_feeds` row and its `feed` instead of from `RssConfig`.

**Rejected alternative: one `feeds` row per user and URL.** Simpler ownership, but the same URL would be fetched and stored once per user, and the favicon and thumbnail work would repeat too.

### 2. `ConfiguredFeedProvider` per user

Remove the singleton and the file loading. Add:
- `ConfiguredFeedProvider::forUser(User $user)`, which loads the user's `user_feeds` with `feed`, ordered by `position`.
- `ConfiguredFeedProvider::allFollowed()`, used by `UpdateFeedsCommand`, which loads every `feeds` row with at least one `user_feeds` row.

`AppServiceProvider` binds `ConfiguredFeedProvider` with a closure that returns `forUser(auth()->user())`. That works in requests. The command and jobs call the named constructors explicitly. `getAll()`, `getVisible()`, `get()`, `getAsList()` and `getForTag()` keep their signatures. They now only see the user's feeds, so `/f/{feed}` and `/t/{tag}` for a feed the user doesn't follow return the same "not found" as today.

`last_accessed_at` stays on `feeds` and is updated when any user views the feed. That is enough for refresh decisions.

### 3. Fetching all followed feeds

`UpdateFeedsCommand` refreshes the feeds from `allFollowed()`. `RefreshFeedJob` takes a `site` for the favicon. For a URL followed by several users, the site of the oldest `user_feeds` row with a non-empty `site` is used. Feeds nobody follows are no longer refreshed. Their posts disappear through the normal pruning if `APP_PRUNE_POSTS_AFTER_DAYS` is set. Otherwise they stay unused in the database.

### 4. Stars and share list get `user_id`

Recreate `starred_posts` and `shared_posts` with `user_id` (foreign key, cascade on delete). The `url` unique index becomes `unique(user_id, url)`.

All queries in `PostViewController`, `StarredPostController`, `SharePostController` and `StarredFeedController` go through the user's relation (`$user->starredPosts()`, `$user->sharedPosts()`). Rows are never looked up by URL alone.

`StarredPostController::import` (browser stars from older versions) imports into the signed-in user.

Starred thumbnails are copied to `storage/app/public/starred/`. The file name must include the user ID, so two users starring the same post don't share or delete each other's copy. Unstarring deletes only that user's copy.

### 5. `AppSettings` per user

Recreate `settings` with `user_id` and the primary key (`user_id`, `key`). `AppSettings` gets a constructor parameter `User $user`, and `saved()` and `save()` filter by it. The resolution order stays: saved for this user → environment config → built-in default.

The container binding resolves `new AppSettings(auth()->user())` for requests. Code without a request user creates it explicitly.

### 6. Share text generation uses the owner's settings

`GenerateShareTextJob` takes the `SharedPost` ID instead of the URL and loads the row with its user. `ShareTextGenerator` gets `AppSettings` for that user, not from the container. A job whose row is gone (removed meanwhile) does nothing, as today.

### 7. Feeds menu without a file

`feedRows()` reads `user_feeds`. `updateFeeds` validates as today and replaces the rows (decision 1). The UI adds:
- A colour field: a colour input plus text, empty for "default".
- A "Hidden" checkbox per row.

The notes about comment lines, file permissions and read-only mounts are removed. `RssConfig`, `tests/Unit/RssConfigTest.php`, `config('app.config_file')`, `APP_CONFIG_FILE` and the `touch /app/storage/feeds.txt` line in `run.sh` are removed.

### 8. Empty start

With no `user_feeds`, the posts views show "No feeds yet." and a link to `/settings/feeds`, instead of an empty list. The starred and share views are unaffected.

### 9. Blank-setup migrations

Per the decision to start blank:
- The migrations drop and recreate `starred_posts`, `shared_posts` and `settings` with the new columns, and remove `storage/app/public/starred/*`.
- `feeds` and `posts` are kept. They hold only fetched public data, and users who add the same URLs get the existing posts immediately. Without followers, they age out through pruning.

A `down()` restores the old table shapes without data.

## Risks / Trade-offs

- **Shared favicon site:** two users who follow the same URL with different `site=` values see the same favicon, taken from the oldest non-empty `site` (decision 3). This only matters for aggregator feeds such as Google News. A per-user favicon would need favicon storage per `user_feeds` row. That is left out for now.
- **Data loss on upgrade:** intentional (blank setup). The README upgrade note must say clearly that stars, share list, settings and `feeds.txt` are not carried over, and suggest copying the share texts and noting the feed URLs before updating.
- **Query scoping mistakes:** a missed unscoped query would leak data between users. Every controller test gets a two-user isolation case (tasks), and a grep check in the tasks looks for `StarredPost::query()`, `SharedPost::query()` and `Setting::query()` outside their user-scoped accessors.
- **Removed plain-text config:** people who managed `feeds.txt` with Git or Ansible lose that path. That was accepted as a trade-off for per-user feeds without import or export.
