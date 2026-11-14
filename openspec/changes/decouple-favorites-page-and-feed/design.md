# Design

## Context

The motivation is in proposal.md. The current code couples the two switches in three places:

- `FavoritesPageController::resolve()` filters on `is_public = true` for both the page and the feed, and `feed()` then also checks `feed_public`.
- `FavoritesSettingsController::update()` calls `ensurePublicId()` only when `is_public` is on.
- `FavoritesSettings.vue` disables the feed switch with `:disabled="!form.is_public"`. It shows the page address whenever `page_url` exists, even while the page is off. It shows the feed address only when both switches are on in the unsaved form.

The `favorites_pages` table already stores the two booleans separately, so no schema change is needed.

## Goals / Non-Goals

**Goals:**
- The page and the feed each depend on their own switch, plus the shared plan, suspension and existence checks.
- The page's existing HTML endpoint becomes easy to find from the menu.

**Non-Goals:**
- No separate IDs or addresses for the page and the feed.
- No change to the personal token feed `/favorites?token=…`.
- No layout changes on the public page. The layout picker stays visible even while the page is off, because its value is kept for later.

## Decisions

1. **Split `resolve()` into a shared lookup plus a per-endpoint switch check.** `resolve($id)` finds the row by `public_id` and applies the suspension and entitlement checks. `page()` then aborts unless `is_public`, and `feed()` aborts unless `feed_public`. All failures stay a plain 404, so a hidden endpoint reveals nothing. A query scope per switch was the alternative, but it repeats the shared checks. This keeps one lookup path.

2. **Feed channel `<link>`.** RSS 2.0 requires a channel link to an HTML page. While the page is public the link stays the page's address, and otherwise it is `MailUrl::to('/')`, the site's home on APP_URL. Linking the feed to itself was rejected because it is not an HTML page. Linking to the hidden page was rejected because it would point readers at a 404.

3. **ID creation.** `ensurePublicId()` runs when either switch is saved on. The ID stays permanent and shared, so turning the page on later reuses the feed's address.

4. **The menu shows addresses from the saved state, not the form.** The controller's `props()` returns `page_url` only while `is_public` is saved on, and `feed_url` only while `feed_public` is saved on (both null otherwise). The Vue component replaces them after each save, which it already does. An address therefore never appears before it actually works. The alternative was to show it as soon as the switch is flipped, but the address would 404 until the owner saves. "Open page" is an `<a target="_blank" rel="noopener">` beside Copy.

5. **Data migration instead of a behaviour flag.** A data-only migration runs `UPDATE favorites_pages SET feed_public = false WHERE is_public = false AND feed_public = true`. Its `down()` does nothing, because the old values can't be restored and don't need to be. Keeping the old coupling for existing rows behind a flag would leave two behaviours in the code for good.

6. **Wording.** The page switch help says it publishes "a public web page". The feed help drops "only available while the page is on" and says it is an RSS feed for feed readers that works with or without the page. The personal feed heading says it is an RSS feed for feed readers, so it isn't mistaken for the page.

## Risks / Trade-offs

- [Owners who expected "page off" to hide everything] → The migration covers existing rows. For later changes, the feed help text states that the feed is independent.
- [The migration loses a remembered feed switch for pages that are off] → Accepted. The owner turns it on again in one click, and nothing becomes public unexpectedly.
- [A feed-only owner's feed links to the site home, which may be a login page] → Accepted. It is a valid HTML URL, and the items link to the original articles.

## Migration Plan

Deploy runs the data migration with the other migrations. Rollback means reverting the code. Feeds the migration turned off stay off, which is the safe direction.
