## Why

When a star or share click is refused (rate limit, star limit or share limit), the button flips back without a word, because the posts views have no place for messages. Users don't learn why their click didn't stick (bead rss-4sg).

## What Changes

- The posts views (list, card, compact, grid, flip, and the starred view) show a short notice with the server's message when starring, unstarring, adding to or removing from the share list is refused. The notice disappears by itself after a few seconds.
- When the request fails without a message (e.g. network error), a generic "Couldn't save the change. Try again." is shown.
- The button still flips back as before.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `resource-limits`: adds a requirement that refused star and share clicks show the reason in the posts views.

## Impact

- `resources/js/starred.js`, `resources/js/shared.js`, a new notice store and component, `resources/js/Pages/Posts.vue`.
- Vitest tests for the stores and the notice. No server changes.
