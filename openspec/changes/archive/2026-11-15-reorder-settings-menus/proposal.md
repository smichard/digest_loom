# Proposal

## Why

The settings menus are listed in the order they were added, so the ones people use most (Feeds, Favorites, Digest) sit among the rarely used ones. The `Social Media` label also reads as one platform type, while the menu is about the networks the user shares to.

## What Changes

- The left pane of the settings page lists the menus in this order: `Feeds`, `Favorites`, `Digest`, `Social Networks`, `Newsletter`, `AI`, `Plan`, `General`, `Account`, then `Admin` for administrators.
- `Social Media` is renamed `Social Networks` in the left pane, the menu's page title and every text that names the menu (the share list's hint, the error for an unselected network, the AI tool description, the README).
- Menu URLs do not change: `/settings` still opens `General`, and `/settings/social` stays.
- The requirements that place a menu relative to another (`Social Media` below `Feeds`, `AI` below `Social Media`, `Favorites` after `Newsletter`) are replaced by one requirement that owns the whole order.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `app-settings`: the menu order, the menu name `Social Networks`, and the placement rules that named `Social Media` as an anchor.
- `favorites-page`: the Favorites menu sits directly below `Feeds` instead of after `Newsletter`.

## Impact

- `resources/js/Pages/Settings.vue`: the `MENU` list (order and label).
- `resources/js/Pages/Share.vue`, `app/Http/Controllers/SharePostController.php`, `app/Mcp/Tools/AddToShareList.php`: texts naming the menu.
- Tests asserting the old label (`tests/js/settingsSwitch.test.js`, `tests/Feature/SharePostControllerTest.php`) and any asserting the menu order.
- `README.md` Settings section; `openspec/specs/{app-settings,share-targets,ai-provider}` text that says `Social Media menu`.
- The in-flight change `decouple-favorites-page-and-feed` modifies the same Favorites requirement; this change must be applied and archived after it.
