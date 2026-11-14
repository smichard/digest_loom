# Proposal

## Why

Starred articles are a reader's best curation, but today they can only be shared as a secret RSS URL that works like a password. Pro users want a page they can send to anyone, which looks like the newsletter overview page and is clearly theirs. Doing it on a page of its own also lets the secret feed URL stay private while a separate, intentional public feed is offered.

## What Changes

- A new `Favorites` settings menu. It holds a switch that publishes the starred articles on a public page, the layout choice (`List`, `Cards`, `Two-column cards`, each shown as an icon with its name, as for the newsletter design), a switch that publishes an RSS feed, and the personal feed URL moved here from the Account menu.
- A public page at `/<id>/favorites`, where `<id>` is a random 12-character ID created when the page is first turned on. It uses the newsletter public page's look: the brand header and footer, the owner's name, picture and LinkedIn icon, and the starred articles newest first in the chosen layout.
- When the feed is published, an RSS icon (Font Awesome) next to the LinkedIn icon links to a public, token-free feed at `/<id>/favorites.xml`. The existing secret `/favorites?token=…` feed stays as it is, so current subscriptions keep working.
- Both switches are off by default. The page and the public feed are part of the paid plans (Pro and Publisher), not Starter.
- The page uses the visitor's light/dark switch that the newsletter public pages get, so it can be viewed in either theme.
- The Account menu loses the starred posts feed block, and shows the author details (name, picture, LinkedIn) also to Pro accounts, since the page needs them.
- **Not changed:** how starring works, the secret feed's content and token rules, the newsletter and its public pages.

## Capabilities

### New Capabilities
- `favorites-page`: the owner's optional public page of starred articles, its settings menu, address, layouts, theme, plan rule and lifecycle.

### Modified Capabilities
- `starred-feed`: a public, token-free feed of the starred posts that exists only while the owner publishes it; the token feed is managed in the Favorites menu.
- `authentication`: the Account menu no longer holds the feed URL and shows the author details to accounts with newsletters or the favorites page.

## Impact

- Database: a new `favorites_pages` table (user, public ID, page and feed switches, layout).
- Code: a model and controllers for the public page and feed, a public-page view built on `newsletter.layout`, `Entitlements` (a new plan feature), `SettingsController` and `Settings.vue` (new menu, feed block moved out of Account), a shared layout picker extracted from `NewsletterDesign.vue`, account export and deletion, a Font Awesome RSS icon partial next to the LinkedIn one.
- Routes: `/{id}/favorites` and `/{id}/favorites.xml` (public, no session), settings save routes under `/settings/favorites`.
- README and the plan cards' feature list.
- Sequencing: build on `move-author-profile-to-account-settings` (author details on the account) and `per-edition-newsletter-content-and-public-theme` (theme switch and the Font Awesome icon approach); archive those first.
