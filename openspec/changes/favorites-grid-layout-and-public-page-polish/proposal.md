# Proposal

## Why

The public newsletter overview and the favorites page look unfinished next to the app. They show no brand icon in the browser tab, and the LinkedIn and RSS icons sit slightly off the line of the author's name. The favorites page offers only narrow layouts, so an owner with many picks can't show them as a wide gallery. It is also titled "Favorites", which says little to a visitor, and a long list is paged with bare `Older` and `Newer` links that don't suit a card gallery.

## What Changes

- The public newsletter pages (overview, editions, sign-up) and the favorites page declare the Digest Loom favicon set that the app already ships, so the tab shows the brand icon.
- The author block's LinkedIn and RSS icons are vertically centred on the name's line on both the newsletter overview and the favorites page.
- The favorites page gets a fourth layout, `Grid`: cards in a responsive grid that uses the full width of the page. For this layout the heading and the author block (avatar, name, icons) are aligned to the left edge of the grid instead of the narrow centred column.
- The Favorites menu offers `Grid` next to `List`, `Cards` and `Two-column cards`, with its own icon. An existing owner's saved layout is unchanged.
- The favorites page heading, browser title and the list's accessible name change from "Favorites" to "Recommended Reads". The settings menu keeps its name "Favorites".
- Pagination on the favorites page becomes a numbered page navigator (`Previous`, page numbers with gaps, `Next`) and the page size depends on the layout: more rows for `List`, a number of cards that fills whole rows for the card layouts.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `favorites-page`: the page heading, the page-size and pagination requirement, and the layout choice (new `Grid` layout and how the page looks in it).
- `newsletter-public-page`: a new requirement for the favicon and the icon alignment on the public pages.

## Impact

- `resources/views/newsletter/layout.blade.php`: favicon links, and a switch for the wide content container.
- `resources/views/newsletter/partials/author.blade.php`: icon alignment.
- `resources/views/newsletter/favorites.blade.php`: heading, grid markup, numbered navigator.
- `app/Http/Controllers/FavoritesPageController.php` and `app/Models/FavoritesPage.php`: new layout constant, page size per layout, page-number data for the navigator.
- `app/Http/Controllers/FavoritesSettingsController.php`: accepts `grid`.
- `resources/js/Parts/LayoutPicker.vue` and `FavoritesSettings.vue`: icon and name for `Grid`.
- Tests for the favorites page, the settings and the public layout.
- No schema change: `layout` is a string column. The newsletter overview's own `Older`/`Newer` paging is not touched.
