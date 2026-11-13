# Proposal

## Why

Two `« Back` style links still add little. The Admin console shows `« Settings` in its left pane, although the main navigation already leads to Settings. Clicking a tag or searching shows `« Back` and shifts the toolbar, although the main navigation's `Posts` item already leaves the filtered page.

## What Changes

- The Admin console no longer shows the `« Settings` link in its left pane.
- The `« Back` link is no longer shown on a tag page or a search result.
- The link stays for feed pages and pages after the first.
- No address, query parameter or request changes.

## Capabilities

### New Capabilities

### Modified Capabilities
- `admin-console`: the console has no link back to the settings.
- `post-flip-view`: the "Back keeps the drawer open" and "Back link label" requirements say when the `« Back` link is shown.

## Impact

- `resources/js/Pages/Admin.vue`: the `#sidebar` template holding the link.
- `resources/js/Parts/PostsToolbar.vue`: `props.tag` and `props.search` in the `filtered()` condition, used by the sidebar toolbar and the flip drawer.
- `tests/js/postsToolbar.test.js`: any case that expects the link on a tag page or a search result.
- Depends on the unarchived change `remove-back-link-on-time-and-starred`, whose delta rewrites the same two `post-flip-view` requirements. Archive that change first; the deltas here build on its wording.
