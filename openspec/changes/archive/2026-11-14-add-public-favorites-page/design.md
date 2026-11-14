# Design

## Context

Starred posts are published only as the secret token feed (`StarredFeedController`, route `/favorites`), whose URL, copy and regenerate buttons sit in the Account menu (`Settings.vue`, `SettingsController::account`). Newsletter public pages (`NewsletterArchiveController`, `newsletter/layout.blade.php`) run without the session, are checked on every request and paginate editions. Plans come from `Entitlements::plan()` with boolean features (`sharing`, `ai`, `digest`, `newsletter`); newsletters are 404 on installations that don't offer them and show an upgrade note in the menu on plans without them. The newsletter design picker (`NewsletterDesign.vue`) draws `List`, `Cards` and `Two-column cards` as inline SVG icons with radio inputs. See proposal.md for motivation.

## Goals / Non-Goals

**Goals:**
- A public starred page and an optional public feed, off by default, in the paid plans.
- Reuse the newsletter public page's layout, theme switch, author block and paging pattern, and the template picker's look.
- Leave the secret token feed and every existing subscription untouched.

**Non-Goals:**
- Per-article hiding, tags, search or a custom title or description on the page.
- Comments, counters, sign-up forms or any tracking.
- Moving the public layout out of the `newsletter` view folder.

## Decisions

**A `favorites_pages` table, created on first save.** Columns: `user_id` (unique), `public_id` (12 random lower-case letters and digits, unique, set the first time the page is turned on), `is_public`, `feed_public`, `layout` (`list`, `cards`, `two-column`, default `list`). Alternative: columns on `users`. Rejected: the author columns are already being added there, and the newsletter keeps its own settings in its own table, so this mirrors it and keeps the public lookup on an indexed table of public things only.

**Random ID, not the account ID.** Numeric IDs can be counted and probed. The address `/{id}/favorites` has a first segment of exactly 12 `[a-z0-9]` characters, which no existing route has (`newsletter/{id}` begins with the word `newsletter`), and the single-segment `/favorites` stays the token feed. The ID is never changed or reused.

**Two public routes beside the newsletter archive routes.** `GET /{id}/favorites` and `GET /{id}/favorites.xml`, `throttle:read`, outside the session group as the archive is, so they can't set cookies and a response never depends on a login. Both answer 404 for an unknown ID, a page that is off, a suspended account or a plan without the feature, and send `no-cache` so a turn-off or an unstar is never served stale. Alternative: cache the page. Rejected: the newsletter spec already chose revalidation and a page this small doesn't need it.

**Settings under `/settings/favorites`.** `PUT /settings/favorites` saves the page switch, feed switch and layout in one request, answering 422 with "The favorites page is part of Pro." where the plan lacks the feature, as the newsletter does with its plan note. The feed regenerate route stays where it is (`POST /settings/account/feed-token`), only the button moves; its URL is added to the new menu's props and removed from the Account props.

**A plan feature `favorites_page`.** `Entitlements::plan()` gets it as true for Pro, Publisher and self-hosted, false for Starter, and `featureLabels()` lists it so the plan cards show it. The Favorites menu is visible to everyone because the personal feed URL must stay reachable on Starter; only its page controls depend on the feature.

**Public feed shares the token feed's builder.** The item mapping in `StarredFeedController` moves into a small class used by both controllers, so the two feeds can't drift. The public feed differs only in the channel link (the page), the self link and the absence of any token. The `<link rel="alternate">` announced in the app's own pages keeps pointing at the token feed.

**Page content comes from `NewsletterProfile::author()` for the account.** The author block uses the account's name, picture and LinkedIn address from `move-author-profile-to-account-settings`. The page title is the fixed word "Favorites" and no account or sign-in name is ever used, so an OIDC or email-based name can't leak. The author fields in the Account menu and their endpoints become available to accounts that have newsletters or the favorites page, which widens the rule that change introduced.

**Layouts reuse the picker.** The three icon-and-radio blocks are extracted from `NewsletterDesign.vue` into a shared component with the option list as props, used by both menus, so the icons can't diverge. The page renders each layout with Blade partials: a row for `List`, a card for `Cards` and the same card in a two-column grid for `Two-column cards`; a card without a thumbnail uses the existing neutral placeholder.

**Paging like the archive.** 30 posts per page through the paginator, `Older` and `Newer` links without script, 404 for a page past the end.

**Theme and icons.** The theme switch comes with the layout from `per-edition-newsletter-content-and-public-theme`, so the page gets it by extending `newsletter.layout`, and its `localStorage` choice is shared across public pages. The RSS icon is a Blade partial with the Font Awesome Free `rss` path, styled and licensed like the LinkedIn partial in that change.

**Outgoing links.** Each article links to the original with `rel="noopener"`; titles and descriptions are escaped like any public page text.

## Risks / Trade-offs

- [The public page makes starred content, including titles and sources, world-readable] → off by default, search metadata the same as the newsletter pages, clear copy in the menu that the page is public, and a switch that takes it down at once.
- [Public RSS exposes the same list to scrapers] → separate switch, no token in it, and the secret feed stays separate so it can be regenerated without breaking the public one.
- [Extracting the picker touches the newsletter design] → keep its markup and test ids identical and run the newsletter design tests in the same task.
- [`newsletter.layout` is named for the newsletter] → accepted for now; a rename is a mechanical follow-up.
- [This change depends on two unarchived changes] → archive `move-author-profile-to-account-settings` and `per-edition-newsletter-content-and-public-theme` first; the Account menu delta is written on top of the first.
- [A large starred list makes the page heavy] → 30 per page and lazy-loaded images.

## Migration Plan

1. Deploy code and migration; nothing is public until an owner turns the page on.
2. Existing token feed URLs keep working unchanged.
3. Rollback: the table and routes are inert once the menu is gone; the token feed was never touched.
