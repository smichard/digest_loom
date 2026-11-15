# Tasks

## 1. Reorder and rename in the app

- [x] 1.1 In `resources/js/Pages/Settings.vue`, reorder `MENU` to Feeds, Favorites, Digest, Social Networks, Newsletter, AI, Plan, General, Account, Admin and relabel `social` to `Social Networks` (also the comment on the editable copy near line 534); verify the left pane and page title show the new order and name in the browser, and that `/settings` still opens General
- [x] 1.2 Replace `Social Media` in the user-facing texts in `resources/js/Pages/Share.vue`, `app/Http/Controllers/SharePostController.php` and `app/Mcp/Tools/AddToShareList.php`; verify `grep -rn "Social Media" resources app` returns nothing
- [x] 1.3 Update the tests that assert the old name (`tests/js/settingsSwitch.test.js`, `tests/Feature/SharePostControllerTest.php`) and add a test that the menu labels render in the specified order (including the Digest-less and non-admin cases); verify `php artisan test` and the JS test run pass

## 2. Docs and specs

- [x] 2.1 Update the Settings section of `README.md`: list the menus in the new order, rename Social Media to Social Networks, and fix "below Social Media" and "after Newsletter"; verify `grep -n "Social Media" README.md` returns nothing
- [x] 2.2 Add MODIFIED deltas in this change for the remaining `Social Media menu` wording in `openspec/specs/share-targets/spec.md` and `openspec/specs/ai-provider/spec.md` (full requirement blocks, found with `grep -rn "Social Media" openspec/specs`); verify `openspec validate reorder-settings-menus --strict` passes
- [x] 2.3 Confirm `decouple-favorites-page-and-feed` is archived before this change; verify `openspec validate reorder-settings-menus --strict` still passes against the updated main spec
