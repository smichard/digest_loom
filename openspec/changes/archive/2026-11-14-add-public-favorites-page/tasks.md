# Tasks

## 1. Data and plan

- [x] 1.1 Add the `favorites_pages` migration and `FavoritesPage` model (user, 12-character public ID created on first turn-on, page and feed switches, layout), and a `favorites_page` plan feature (true for Pro, Publisher and self-hosted, false for Starter) listed in `featureLabels()`; verify with unit tests for the ID format and uniqueness and for each plan's feature, and that `migrate` and a rollback run on every supported database
- [x] 1.2 Add `PUT /settings/favorites` saving the switches and layout, refusing invalid layouts and plans without the feature with "The favorites page is part of Pro."; verify feature tests for save, invalid layout, the Starter refusal, a downgrade that keeps the saved values and the ID staying the same after off and on

## 2. Public page and feed

- [x] 2.1 Extract the starred item mapping from `StarredFeedController` into a shared class and keep the token feed's output byte-identical; verify the existing starred feed tests pass unchanged
- [x] 2.2 Add `GET /{id}/favorites.xml` serving the public feed (channel link to the page, no token) outside the session group with `throttle:read`, answering 404 for an unknown ID, a page or feed that is off, a suspended account or a plan without the feature; verify tests for each case and that the body and links contain no feed token
- [x] 2.3 Add `GET /{id}/favorites` and a Blade view on `newsletter.layout` with the heading "Favorites", the account's author block, 30 articles per page with `Older`/`Newer` links, the empty state and `no-cache`; verify tests for 404s (off, unknown ID, suspended, no plan, page past the end), ordering, paging, unstar, no-author and that the sign-in name never appears
- [x] 2.4 Render the three layouts (list row, card, two-column cards, placeholder for a missing picture) and add the Font Awesome RSS icon partial next to the LinkedIn icon, shown only while the feed is published; verify tests for each layout's markup, the icon with and without a LinkedIn profile, and a check in the browser in light and dark, including the theme switch and its remembered choice

## 3. Favorites settings menu

- [x] 3.1 Extract the template icon picker from `NewsletterDesign.vue` into a shared component and use it in both menus; verify the newsletter design tests pass unchanged and the new component test covers arrow-key selection and the announced name
- [x] 3.2 Add the `Favorites` menu after `Newsletter` with the page switch, layout picker, feed switch (disabled while the page is off), the address with a copy button, the upgrade note on Starter and the personal feed URL with copy and regenerate; verify with a browser check on every state and JS tests for the menu entry and the switches
- [x] 3.3 Remove the feed block from the Account menu and its props, and show the author details to accounts that have newsletters or the favorites page (widening the gate on the author endpoints from `move-author-profile-to-account-settings`); verify the Account menu tests and that a Pro account sees the author fields while a Starter account does not

## 4. Lifecycle, docs and wrap-up

- [x] 4.1 Add the page settings and ID to the account export and delete them with the account; verify the export and deletion tests
- [x] 4.2 Document the page, the public feed, the plan rule and the two feeds in the README, and the new routes in the reverse-proxy and security-header notes where public newsletter routes are listed; verify the README matches the menu and routes
- [x] 4.3 Run the full PHP and JS suites, the front-end build and `openspec validate add-public-favorites-page --strict`; verify all pass, then publish a page as a Pro test account and read it as a visitor in a private window in both themes

## Workflow follow-up

- Archive `move-author-profile-to-account-settings` and `per-edition-newsletter-content-and-public-theme` before applying this change.
- Archive this change after the project's review requirements are satisfied.
