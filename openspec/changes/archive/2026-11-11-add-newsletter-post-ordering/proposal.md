# Proposal

## Why

The link section of a newsletter edition lists posts in the order they were added. A newsletter creator who wants to lead with the strongest story, or tell the stories in a sensible order, can only remove and re-add posts. Letting them arrange the posts, by dragging or by keyboard, gives them the narrative control the edition needs, with the result carried into everything generated from the edition.

## What Changes

- **Reorder in the editor.** Each post in the current edition's link section gets a drag handle (only the handle drags), a lifted look and a drop placeholder while dragging, an instant reorder without a reload, Escape to cancel, touch support by press-and-hold, and auto-scroll near the edges.
- **Without a pointer.** "Move up" and "Move down" buttons on every post, keyboard grab/move/drop on the handle (Space or Enter, arrows, Escape), and a live region announcing "'<title>' moved to position 3 of 12".
- **Saved by itself.** The order is saved after a short pause (about 500 ms) so quick moves go out together, with an "Order saved" indicator, an "Undo" for the last change, and a revert with an error message when saving fails.
- **One order everywhere.** The edition's stored `position` already feeds the preview, the send, "View Online" and the public edition page; a new endpoint writes that position, so all outputs follow it, and a sent edition keeps the order it was sent with.
- **Stable.** New posts are appended at the end; removing a post leaves the order alone; editions never rearranged show the order they always had. No migration.
- **Last write wins** for two sessions, documented, with posts added or removed in the meantime handled tolerantly. Editions of 50+ posts stay smooth.

Out of scope, noted as follow-ups: the same ordering for email digests, a reusable default order per template, sections or headings between groups of posts.

## Capabilities

### New Capabilities

None.

### Modified Capabilities
- `newsletter`: the link section lists posts in the user's order; new requirements for dragging, pointer-free reordering, automatic saving with undo, one order for all outputs, add/remove stability, who may reorder, last-write-wins and large editions.

## Impact

- Backend: one route and a method in `NewsletterController` (`PUT /newsletter/items/order`) that applies an ordered list of post URLs to the current edition's `position` values, tolerant of unknown and missing URLs; a small `NewsletterEdition::arrange()` helper; tests. The ordering query (`position`, `id`) and the renderer are unchanged, so no output code changes.
- Frontend: a sortable list part (`SortableItems.vue`) used by `Newsletter.vue`, a drag library, a live region and an "Order saved / Undo" status; tests.
- Dependencies: `@dnd-kit/vue` (0.5.x, pointer, touch and keyboard sensors) if it proves stable, otherwise `sortablejs`.
- Data: none; `newsletter_items.position` exists. Docs: README newsletter chapter.
