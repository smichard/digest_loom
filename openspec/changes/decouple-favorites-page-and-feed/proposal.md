# Proposal

## Why

The Favorites menu ties the public RSS feed to the public page: the feed switch is greyed out until the page is on, and turning the page off takes the feed down. An owner who only wants to share a subscribable feed, without a public web page, can't do that. The menu also makes the HTML page hard to find. The page already exists at `/<id>/favorites`, but its address only appears after a save. The XML feeds, including the personal token feed that every account sees, are always on screen, so the menu reads as if only an XML file is offered.

## What Changes

- The page switch and the feed switch become independent. Each can be on or off whatever the other says, and the feed switch is no longer disabled while the page is off.
- `/<id>/favorites.xml` is served whenever the feed switch is on, even while the page is off. `/<id>/favorites` is served whenever the page switch is on. Plan, suspension and deletion rules keep applying to both.
- **BREAKING** (behaviour): turning the page off no longer takes a published feed down. Owners who relied on that must also turn the feed switch off. A one-off data migration turns off any feed switch that is saved on while its page is off, so the update makes nothing public that was hidden before.
- The page's permanent ID is created the first time either switch is turned on and saved, so a feed-only owner gets an address too.
- The page shows the RSS icon only while both the page and the feed are public, as before.
- While the page is off, the feed's channel `<link>` points to the site's home address instead of the hidden page.
- The menu shows each public address, with Copy, as soon as its switch is saved on. The page address also gets an "Open page" link. The texts state which address is the HTML page and which are RSS feeds, and the personal token feed is labelled as an RSS feed for feed readers.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `favorites-page`: the menu requirement (independent switches, addresses and labels), the ID requirement (ID made when either switch is turned on), the public feed requirement (independent of the page, channel link while the page is off), the removal of "Turning the page off takes the feed down", and a new requirement that the update publishes nothing that was hidden.

## Impact

- `app/Http/Controllers/FavoritesPageController.php`: `resolve()` no longer requires `is_public` for the feed. The page and the feed check their own switch.
- `app/Http/Controllers/FavoritesSettingsController.php`: make the ID when either switch is on.
- `app/Models/FavoritesPage.php`: no schema change. The `url()`/`feedUrl()` helpers stay.
- `resources/js/Parts/FavoritesSettings.vue`: the feed switch is enabled independently, the addresses are shown per saved switch, the "Open page" link, and the reworded help texts.
- Tests: `tests/Feature/Favorites/FavoritesPublicPageTest.php`, `tests/Feature/Favorites/FavoritesSettingsTest.php`, `tests/js/favoritesMenu.test.js`.
- README section on the favorites page, if it describes the coupling.
- A data-only migration on `favorites_pages`, with no schema change. No new dependency and no route change.
