# Proposal

## Why

On the Newsletter page, as soon as a user starts dragging a post to a new place in the current edition, a menu appears at the top of the page. It is not part of the page: it shows up only during a drag and gets in the way. rss-9qo already removed the copy of the post that flashed up after a drop (the drop animation); this one is shown from the start of the drag and is still there.

Observed in the screenshot `openspec_screenshot/newsletter.png` (taken on the deployed app, mid-drag of the second post): a strip with the dragged post's title, feed, description, move up and move down arrows and Remove button is drawn at the very top-left of the browser viewport, over the page header and the top of the sidebar, about twice as wide as the list. At the same moment the real row in the list is still in its place, drawn with the lifted look (ring and shadow). So the "menu" is the library's lifted copy of the row, which is not placed where the row is, rather than something that belongs to the page.

## What Changes

- **No menu while dragging.** From the moment a drag starts until it ends or is cancelled, the only things drawn for the dragged post are its lifted look and the placeholder in the list. No extra copy of the post, and no extra row of buttons, appears at the top of the page or anywhere else.
- **Nothing else changes.** The handle, the lifted look, the placeholder, Escape to cancel, touch, keyboard, the move buttons, the live announcements, the instant drop, the automatic save with "Order saved" and "Undo" all stay as they are.

Out of scope: any other change to reordering, the save and undo behavior, and the drag library itself.

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `newsletter`: dragging a post shows no extra menu or copy of it at any point of the drag.

## Impact

- Frontend: most likely `resources/js/Parts/SortableItems.vue` and/or `resources/js/Parts/SortableItem.vue` (the drag provider's configuration or the dragged row's markup), to be confirmed by the reproduction. No backend, data, mail or documentation change.
- Tests: the jsdom tests mock the drag library and cannot see this, so the check is a real-browser run against a scratch instance, as in rss-9qo.
