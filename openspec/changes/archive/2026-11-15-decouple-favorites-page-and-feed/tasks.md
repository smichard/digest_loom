# Tasks

## 1. Public endpoints

- [x] 1.1 In `FavoritesPageController`, make `resolve()` look up the row by `public_id` with only the suspension and entitlement checks. Make `page()` abort 404 unless `is_public`, and `feed()` abort 404 unless `feed_public`. Verify with `php artisan test --filter=FavoritesPublicPageTest`.
- [x] 1.2 Set the feed's channel `<link>` to the page address while the page is public, and to `MailUrl::to('/')` otherwise. Verify with a new test "feed without the page has the site home as its link and the page is 404".
- [x] 1.3 Replace `test_the_feed_is_404_while_its_switch_is_off_and_keeps_the_value_while_the_page_is_off` with tests for "Feed off", "Feed without the page" and "Page off keeps the feed". Keep the RSS-icon test, which shows the icon only while both are on, and add a case with the page on and the feed off. Verify that `php artisan test tests/Feature/Favorites` passes.

## 2. Settings save and menu props

- [x] 2.1 In `FavoritesSettingsController::update()`, call `ensurePublicId()` when `is_public` or `feed_public` is saved on. Verify with a new test "saving only the feed makes the ID, and turning the page on later keeps it".
- [x] 2.2 In `FavoritesSettingsController::props()`, return `page_url` only while `is_public` is saved on and `feed_url` only while `feed_public` is saved on, both null otherwise. Update `test_the_menu_props_on_a_plan_with_the_page` and add a props test for the feed-only case. Verify that `php artisan test --filter=FavoritesSettingsTest` passes.

## 3. Data migration

- [x] 3.1 Add `database/migrations/2026_11_27_000000_turn_off_hidden_favorites_feeds.php`. Its `up()` sets `feed_public = false` where `is_public = false AND feed_public = true`, and its `down()` does nothing. Verify with a feature test that seeds the three combinations, runs the migration, and checks that only the hidden feed was turned off.

## 4. Favorites menu UI

- [x] 4.1 In `FavoritesSettings.vue`, remove the `:disabled`/opacity coupling from the feed switch. Show the page address block only while `pageUrl` is set, and the feed address block only while `feedUrl` is set (both come from the saved props or the save response). Add an "Open page" link (`target="_blank" rel="noopener"`) next to Copy on the page address. Verify with `npx vitest run tests/js/favoritesMenu.test.js`.
- [x] 4.2 Reword the help texts. The page is "a public web page". The feed is "an RSS feed for feed readers, works with or without the page", and the "only available while the page is on" sentence goes. The personal feed heading or text names it as an RSS feed for feed readers. Verify visually on `/settings/favorites` and with the test in 4.3.
- [x] 4.3 In `tests/js/favoritesMenu.test.js`, replace "the feed switch is disabled while the page is off" with "the feed switch works while the page is off". Add tests for "feed-only save shows the feed address and no page address", "the page address has an Open page link" and "an address disappears after its switch is saved off". Verify that `npx vitest run tests/js` passes.

## 5. Documentation and integration

- [x] 5.1 Update the Favorites bullet in `README.md` (around line 710). Remove "(only while the page is on)", state that the switches are independent and that the feed has no token, and mention the Open page link. Verify by reading the section, and check that no other README passage describes the coupling (`grep -n "while the page is on" README.md` returns nothing).
- [x] 5.2 Run the full suite (`php artisan test` and `npx vitest run`) and verify that both pass. Then run `openspec validate decouple-favorites-page-and-feed --strict` and verify it reports no errors.

## Workflow follow-up

- Archive the change with `/opsx:archive` after review.
