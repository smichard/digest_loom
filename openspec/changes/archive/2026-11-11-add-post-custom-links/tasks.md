# Tasks

## 1. Data and rules

- [x] 1.1 Add the `custom_links` table (`user_id` cascade, `post_url`, `post_hash` indexed with `user_id`, `url`, `label`, `position`) and the `CustomLink` model with `User::customLinks()`; verify: a model test creates links, finds them by user and post hash, and cascades on user deletion
- [x] 1.2 Add `App\Posts\CustomLinks` (trim, `http`/`https` check on the parsed URL, URL 2048 and label 50 limits, cap of ten per user and post inside a transaction, next `position`, domain fallback helper, hash lookup that compares the full URL, `pruneOrphans()`); verify: unit tests for `javascript:` and `data:` and `ftp:` refused, a missing scheme refused, trimming, a 51-character label refused, the eleventh link refused, positions increasing, `www.` dropped from the domain label

## 2. API

- [x] 2.1 Add `POST /posts/links`, `PUT /posts/links/{link}` and `DELETE /posts/links/{link}` (`throttle:write`) returning the post's current links, owner-scoped, and requiring `post_url` to be a post the user can see or has starred or shared (design decision 3); verify: feature tests for create, edit keeping the position, delete leaving the post, star and share entry untouched, validation errors per field, another user's link giving 404, an unknown post URL refused, unauthenticated refused, the cap on the server

## 3. Showing links without extra queries

- [x] 3.1 Add the one-query helper and pass `customLinks` (map by post URL) from `PostViewController` (home, tag, feed, starred) and the share list; verify: a feature test that a page of 30 posts with links runs one links query (query count asserted) and that user B's page has none of A's links
- [x] 3.2 Add `customLinks.js` (store updated from API responses) and `LinkButton.vue`, `LinkForm.vue` (URL and label fields, existing links with edit and `InlineConfirm` delete, limit note, focus handling, Escape) next to the star and share buttons in `Post.vue`; verify: vitest for the store (add, edit, delete, replace from response) and the domain-label helper, and in the dev server add, edit and delete work without a reload
- [x] 3.3 Add the `CustomLinks.vue` group (icon, label or domain, new tab, `rel="noopener noreferrer"`) to `Post.vue` in every format, to `FlipTile.vue` and to `Share.vue` (read-only there), with the count indicator in the action row; verify: in the dev server a post with 0, 1 and 10 links in card, grid, list, compact and flip view shows the group or count correctly, in light and dark theme and at phone width, with a keyboard-only add/save/close pass that returns focus to the action

## 4. Digest and newsletter

- [x] 4.1 Add `links` to digest items in `SendDigestJob` and the "Links:" sub-list to `mail/digest.blade.php` and `digest-text.blade.php`; verify: updated digest mail tests for a post with two links (HTML and text), without links (unchanged output), another user's links absent, and `<b>x</b>` in a label escaped
- [x] 4.2 Add `links` to `NewsletterRenderer::snapshot()` items and the "Links:" sub-list to both newsletter views and layouts (HTML and text); verify: tests for preview and send, the stored document being what "View Online" and the public edition page return, a link deleted after sending still shown in the sent edition, items without links unchanged, cards and list layouts

## 5. Cleanup, export and docs

- [x] 5.1 Call `pruneOrphans()` after `PostPruner::prune()` and `pruneFeed()`; verify: tests for a pruned unstarred post losing its links, a pruned starred post keeping them, a pruned shared post keeping them, unstarring later and pruning again removing them, and account deletion removing all
- [x] 5.2 Add the `custom_links` list to the data export; verify: `DataExportTest` case with two links on one post
- [x] 5.3 Update the README: custom links (adding, limits, where they show, that they appear in sent newsletters and public pages, cleanup); verify: the section matches the specs and says the cap is ten

## 6. Verification

- [x] 6.1 Run `php artisan test` (only the known local-env failures), `./vendor/bin/phpstan analyse --memory-limit=1G`, `npm test`, `npm run build`; verify: all clean
- [x] 6.2 Check in a browser against the local container, desktop and phone width, in the dev server and a production build: add, edit, delete, cap message, indicator, share list, a digest and a newsletter preview and sent edition with zero, one and many links; verify: each behaves as specified and the post list shows no visible slowdown with links present

## Workflow follow-up

- Candidates for the MCP backlog: `add_custom_link`, `list_custom_links`; later epics: reordering, a private flag per link, adding a post by URL.
