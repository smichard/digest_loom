# Proposal

## Why

Personal custom links on posts (change `add-post-custom-links`, bead `rss-7ji`, commit `a5c00bd`) were built but not as intended. The owner will specify the feature again later, so the current implementation and its specs are taken out instead of being reworked in place.

## What Changes

- **Remove the feature end to end.** The "Add link" action and form, the links group on posts and in the share list, the `/posts/links` endpoints, the "Links:" sub-lists in digests and newsletter editions, the pruning step, the export field and the README section all go.
- **Drop the `custom_links` table.** The migration that created it has already run in production and locally. It is deleted and a new migration drops the table, so existing databases lose it and any links saved in it, and fresh installs never get it.
- **Retire the specs.** The `custom-links` capability is removed and the four requirements it added to `share-list`, `email-digest`, `newsletter` and `data-export` are removed, which restores those specs to their state before `add-post-custom-links`.
- **Keep the history.** The archived change `2026-11-11-add-post-custom-links` and commit `a5c00bd` stay as a reference for the later attempt. Nothing else from the epic is touched.
- **BREAKING (data):** all saved custom links are deleted with the table. Sent newsletter editions already store their rendered HTML, so editions sent with a "Links:" list keep showing it; nothing re-renders them.

Out of scope: any replacement design, changes to other newsletter, digest or share list behavior, and deploying the revert (the design records the order that avoids an error window).

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `custom-links`: retired, every requirement removed.
- `share-list`: the entries no longer show custom links.
- `email-digest`: digests no longer list custom links.
- `newsletter`: editions no longer list custom links.
- `data-export`: the export no longer contains custom links.

## Impact

- Data: migration `2026_11_19_000000_create_custom_links_table` deleted, a new migration drops `custom_links` (destructive, once, in each database).
- Backend: `CustomLink`, `Posts\CustomLinks`, `PostLinkController` and their wiring in `User`, `PostViewController`, `SharePostController`, `PostPruner`, `SendDigestJob`, `DigestMail`, `NewsletterRenderer`, `AccountController` and `routes/web.php` are removed.
- Frontend: `LinkButton.vue`, `LinkForm.vue`, `CustomLinks.vue`, `customLinks.js` and the hunks in `Post.vue`, `FlipTile.vue`, `Posts.vue` and `Share.vue`. `resources/js/Parts/Link.js` is an unrelated Inertia link wrapper that happens to be named `CustomLink`; it stays.
- Mail: the "Links:" blocks in the digest and newsletter views.
- Tests: the six custom-link test files (five PHP, one JS) and the custom-link cases in four shared test files.
- Docs: the README feature bullet and "Custom Links" section.
- Production: it runs this feature since the 2026-11-11 deploy (`cd01056`).
