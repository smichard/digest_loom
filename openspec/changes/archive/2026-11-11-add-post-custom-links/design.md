# Design

## Context

Stars (`starred_posts`) and the share list (`shared_posts`) are keyed by post URL with a snapshot of the post, so they outlive pruned posts; the client keeps a small store (`starred.js`) and pages receive `starredUrls`. Posts are shared by all users through `posts` (feed_id, url) and reach the user through `ConfiguredFeedProvider`/`PostProvider`; `PostPruner` deletes old posts and unfollowed feeds' posts daily. `Post.vue` shows actions (`ShareButton`, `StarButton`) only when `actions` is true (the share list passes false). Digest items are built in `SendDigestJob` and rendered by `mail/digest(.text).blade.php`. Newsletter editions copy share-list entries into `newsletter_items`; `NewsletterRenderer::snapshot()` turns an edition into data for the HTML and text views, and sending stores the rendered documents, which "View Online" and the public archive show unchanged.

## Goals / Non-Goals

**Goals:** a small, per-user links feature that shows wherever a post shows for that user, with no extra query per post.

**Non-Goals:** manual posts, reordering, link previews or checks, MCP tools, plan limits.

## Decisions

1. **Key by user and post URL, not by `posts.id`.** The epic suggests `post_id`, but posts are pruned and the same article can exist in several feeds, while stars and shares already key on URL and must survive pruning. `custom_links`: `user_id` (cascade), `post_url` (2048), `post_hash` (SHA-1 hex of the URL, indexed with `user_id` so lookups don't index a 2048-character column), `url` (2048), `label` (50, nullable), `position`, timestamps. Alternative: `post_id` with cascade. Rejected: links would vanish with a pruned but starred post, and differ per feed copy.
2. **Rules in one service.** `App\Posts\CustomLinks` validates and normalises (trim; `http`/`https` scheme check on the parsed URL, length, label length), enforces the cap of ten per (user, post) inside a transaction, and assigns `position` as the next number. The controller and later callers (MCP) use it. Labels are stored as entered and escaped at output everywhere; the domain fallback is computed at display time (`parse_url` host without `www.`), not stored.
3. **API.** `POST /posts/links` (`post_url`, `url`, `label`), `PUT /posts/links/{link}`, `DELETE /posts/links/{link}`, all `throttle:write`, owner-scoped (another user's link is a 404). Each returns the post's current links so the client replaces its copy. `post_url` must be a post the user can see or has starred/shared; otherwise a link could be attached to an arbitrary string. Check: the URL exists in the user's visible feeds' posts, or among their stars or shares.
4. **No N+1 on pages.** Each view that returns posts (home, tag, feed, starred, share list) collects the page's post URLs, hashes them and runs one query `whereIn post_hash` for the user, and passes `customLinks` as a map keyed by post URL, next to `starredUrls`. A post's JSON is untouched. The flip view uses the same map.
5. **Client store.** `customLinks.js` (like `starred.js`) holds the map, exposes `forPost(url)`, and updates from API responses, so adding, editing and deleting change every rendered copy of the post at once without a reload. `LinkButton.vue` (icon with count, opens the form) sits in the action row in `Post.vue`; `LinkForm.vue` is a small popover/dialog with URL and label fields, the list of existing links with edit and `InlineConfirm` delete, the "limit reached" note, focus moved in on open, Escape to close and focus returned. A `CustomLinks.vue` group renders the links below the description, in `Post.vue` (all formats; compact and flip show the count which opens the form as the list) and in `Share.vue`, whose entries do not show actions: the group is read-only there.
6. **Digest.** `SendDigestJob` loads the user's links for the digest's post URLs with the same one-query helper and adds `links` (label or domain, URL) to each item; both mail views print "Links:" and the list under items that have links, escaping everything. With `add-multiple-digests` in place the helper is the same for every digest.
7. **Newsletter.** `NewsletterRenderer::snapshot()` adds `links` to each item from the owner's custom links by URL (one query), so the preview and the send both include them; sending stores the rendered documents as today, so "View Online" and the public edition page show what was sent and later edits don't change a sent edition. Both views (cards and list layouts, HTML and text) print the sub-list. Draft editions show current links on every preview.
8. **Cleanup.** `PostPruner::prune()` and `pruneFeed()` call `CustomLinks::pruneOrphans()` afterwards: delete a user's links whose `post_hash` has no row in `posts`, no `starred_posts` row and no `shared_posts` row for that user. Because it runs after every prune, unstarring a pruned post is cleaned up by the next run. Account deletion cascades through the foreign key. The data export adds a `custom_links` list.
9. **Visibility.** One rule, taken from the epic's assumption: links appear in everything the user sends or publishes (digests go only to the user; newsletters to recipients and the public archive). The README states it. A per-link "private" flag is the follow-up if it is asked for.

## Risks / Trade-offs

- [Links shown in public newsletters may expose a link the user meant privately] → Documented in the README; the user chooses which posts enter an edition; a private flag is the follow-up if needed.
- [A post's URL is long or unusual] → Lookup uses the hash; the full URL is compared after the hash match so a hash collision cannot show a wrong link.
- [Pruning walks all links] → One delete with `NOT EXISTS` subqueries on indexed hashes; the table is small (ten links per post at most).
- [The share list does not show actions] → Links display there read-only; editing happens in the post views.
- [`posts` are not in the user's feeds any more but a link remains] → Only while the post is starred or shared, by rule.

## Migration Plan

One migration adds `custom_links`; nothing is backfilled. Release in the usual order. Rollback: redeploy the previous image; the table is harmless.
