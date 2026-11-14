## Why

The share list only takes posts that were starred first, so a reader can't pass on an article that did not come through one of their feeds. Adding a link straight to the share list removes the detour and makes the list useful for anything worth sharing.

## What Changes

- The share view (`/share`) gets an `Add link` button in the top right corner, on the same line as the `Share List` title. No other page gets it.
- Clicking it lets the reader enter a URL. The server fetches the page's title, description and thumbnail and adds the link to the user's share list.
- A manually added link behaves like any other entry: it is shown in list view style, gets AI texts for the selected networks when generation on add is switched on (otherwise a `Generate` button per network), can be edited, shared to the networks, removed, and added to the newsletter.
- Fetching the page reuses the existing safe outbound HTTP client and thumbnail rules. Nothing is requested from private addresses.
- If the page can't be fetched or has no usable metadata, the link is still added, with its host as the title, no description and no thumbnail.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `share-list`: links can be added by URL as well as from starred posts, with their page metadata fetched; the per-user rule no longer limits entries to starred posts.

## Impact

- `app/Share/SharedPosts.php`: a second add path that takes a URL instead of a star.
- `app/Http/Controllers/SharePostController.php` and `routes/web.php`: a new `POST /share/links` route.
- `app/Rss/PostThumbnailFetcher.php`: the page metadata (title, description, image) is read from the same page request as the thumbnail, so the page parsing is shared rather than duplicated.
- `resources/js/Pages/Share.vue`: the header button and URL entry.
- No migration: `shared_posts` already holds title, description, thumbnail and a feed summary. Thumbnails are stored under `shared/`, so removal and the newsletter copy work unchanged.
- Out of scope: the MCP `AddToShareList` tool, bulk import, and editing a link's title or description after adding.
