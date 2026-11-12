# Proposal

## Why

On the Newsletter page, when a user drops a post at a new place in the current edition, a copy of the dragged post flashes up near the top of the list with its own row of buttons (move up, move down, Remove) for a moment before the list settles. It looks like a second menu appearing and is confusing: the post is already in its new place. Everything else about dragging works as intended.

## What Changes

- **Remove the leftover copy.** After a drop, no extra copy of the post or of its buttons is shown anywhere. The post goes straight into its new place.
- **Nothing else changes.** The lifted look while dragging, the placeholder, Escape to cancel, touch, keyboard, the move buttons, the live announcements, the automatic save with "Order saved" and "Undo" all stay as they are.

Observed, not assumed: in a scratch instance a headless Chromium drag of the third post to the first place, with frames sampled every 80 ms after the drop, shows a copy of the dragged post with its buttons drawn over the "Links" heading above the list while the real row is still an empty gap; it is gone about 400 ms later. The "Order saved" and "Undo" line under the list is a different, specified element and is not what is removed (recorded assumption: "extra menu" means the copy with the buttons).

Out of scope: any other change to reordering, the save and undo behavior, and the drag library itself.

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `newsletter`: dropping a dragged post shows no leftover copy of it.

## Impact

- Frontend: `resources/js/Parts/SortableItems.vue` (the drag provider's configuration). No backend, data, mail or documentation change.
- Tests: the jsdom tests mock the drag library and cannot see this, so the check is a real-browser run against a scratch instance.
