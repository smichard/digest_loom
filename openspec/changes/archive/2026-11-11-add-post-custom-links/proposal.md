# Proposal

## Why

A post carries only its original article link. People who curate posts, star them, put them on the share list and send them in digests and newsletters often have more to point to: an archive link for a paywalled article, their own take, related reading. Custom links turn a post into a personal reference that follows it everywhere the user sees or sends it.

## What Changes

- **Add, edit, delete.** Every post with actions gets an "Add link" action next to star and share. A small form takes a URL (http or https only) and an optional label of up to 50 characters, shows the domain when there is no label, allows up to ten links per post, and edits and deletes links (with a short confirmation) without a page reload. Keyboard accessible and usable on a phone.
- **Per user, per post URL.** Custom links belong to the user and are keyed by the post's URL, the way stars and the share list are, so they follow the same article across feeds and stay with a starred post after the post is pruned.
- **Shown with the post.** A compact "links" group with icons below the description, an indicator with the count in the action row, in every post format and in the share list. Links open in a new tab with `rel="noopener noreferrer"`.
- **Sent along.** Digests and newsletter editions list a post's custom links in a "Links:" sub-list below the item, in the HTML and text parts. A sent edition keeps its links, so "View Online" and the public edition page show the same.
- **Cleanup.** Links of posts that are pruned and neither starred nor shared are removed by the daily pruning; account deletion deletes them; the data export lists them.

Decisions taken from the epic's assumptions, recorded and not asked: custom links are shown on public surfaces (sent newsletters and their public pages), because sharing is the point; the cap is ten per post; no plan limits; links are ordered by when they were added, reordering is a follow-up.

Out of scope: adding a post by pasting a URL (manual posts), MCP tools for custom links (candidates for the MCP backlog: `add_custom_link`, `list_custom_links`), reordering, link previews, checking that links work.

## Capabilities

### New Capabilities
- `custom-links`: attaching, editing, deleting and showing a user's own links on posts, their limits and validation, and their cleanup.

### Modified Capabilities
- `share-list`: entries show the post's custom links.
- `email-digest`: digests list a post's custom links under its entry.
- `newsletter`: editions list them under each item, in every layout and on every surface that shows the stored edition.
- `data-export`: the export contains the custom links.

## Impact

- Data: a `custom_links` table (user, post URL and its hash, URL, label, position).
- Backend: a `CustomLink` model and a small service for the rules, one controller with create/update/delete routes (`throttle:write`), links attached to the posts of every view with one query per page (`PostViewController`, share list, starred view), `PostPruner` cleanup, digest mail items and views, `NewsletterRenderer::snapshot` and both newsletter views, `AccountController` export.
- Frontend: a link action and form (`LinkButton.vue`, `LinkForm.vue`), a links group in `Post.vue`, `FlipTile.vue` and `Share.vue`, a small client store like `starred.js`, tests.
- Docs: README; no new settings or environment variables.
