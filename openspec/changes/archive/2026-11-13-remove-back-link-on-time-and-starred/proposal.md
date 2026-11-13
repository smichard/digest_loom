# Proposal

## Why

Choosing a time filter such as `24 h`, opening the Starred list, Settings or the Share List makes a `« Back` link appear at the top of the toolbar and shift the layout. The time filter already has `All` to undo it, and the main navigation already has `Posts`, so the link adds nothing for these four views.

## What Changes

- The `« Back` link is no longer shown when the only active filter is the time filter (`since`), nor on the Starred view.
- The Settings page and the Share page no longer show their `« Back` link in the left pane.
- The `?from=starred` parameter that only the Share page's back link read is no longer added to the `Share List` navigation link.
- The link stays where it is today for search results, tag pages, feed pages and pages after the first.
- No address, query parameter or request changes.

## Capabilities

### New Capabilities

### Modified Capabilities
- `share-list`: the share view no longer has a `« Back` link.
- `app-settings`: the settings page no longer offers a link back to the posts.
- `post-flip-view`: the "Back keeps the drawer open" and "Back link label" requirements say when the `« Back` link is shown.

## Impact

- `resources/js/Parts/PostsToolbar.vue`: the `filtered()` condition that shows the link, used by the sidebar toolbar and the flip drawer.
- `resources/js/Pages/Settings.vue` and `resources/js/Pages/Share.vue`: the link and its `backHref` helper in Share.
- `resources/js/Pages/Posts.vue`, `AppShell.vue`, `AppNav.vue`, `BottomNav.vue`: the `shareHref` prop that only carried `?from=starred`.
- Any front-end or feature test that expects the link on a `since` or starred page.
