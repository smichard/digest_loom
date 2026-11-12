# Design

## Context

`SortableItems.vue` wraps its rows in the drag library's `DragDropProvider` (`@dnd-kit/vue` 0.5.3) with the default plugins, except that the feedback plugin has `dropAnimation: null` (rss-9qo). `SortableItem.vue` registers each `<li>` with `useSortable`, with the grip button as the handle. While a row is dragged, the library lifts it into the browser's top layer and moves it with the pointer, and leaves a placeholder in the list. `isDragging` adds a lifted look (`relative z-10`, shadow, ring) to the row. Each row holds the post, the move up and move down buttons and Remove, so a lifted row is itself a strip with a row of buttons.

Observed in the user's screenshot (`openspec_screenshot/newsletter.png`, mid-drag on the deployed app): one copy of the row, with its buttons, is drawn at the top-left corner of the viewport and about 2.2 times the list's width, while the original row stays in the list with the lifted look from `isDragging` (ring, shadow). The copy is therefore the library's lifted element drawn at the wrong place and size, not a separate page element. Two things are not yet known: why it is misplaced (candidates: the feedback plugin measures or positions the row against a different box than the list because of the app shell's layout, such as a scrolling container or a transformed ancestor; the `relative z-10` class added to the row while dragging interfering with the library's fixed positioning of it) and whether it follows the pointer from there. The first task finds out.

## Goals / Non-Goals

**Goals:**
- No extra menu, copy or row of buttons is drawn at any moment of a drag, a drop, a cancel or a keyboard move, other than the lifted post and the placeholder.
- Every other drag behavior stays exactly as it is.

**Non-Goals:**
- Replacing the library, changing the rebuild of the list after a drag, or restyling the lifted look.

## Decisions

**Identify the element before changing anything.** The first task reproduces the bug in a real browser and samples the page at the start of a drag (every 80 ms for the first half second, then at rest mid-drag): which elements are in the top layer, which elements carry the post's buttons and where they are, and the bounding box and classes of the element that is at the top of the page. The result is written into this design before the fix, answering the open questions above. Reason: rss-9qo's fix was found by observation, and a guess here would risk a second round of the same bug.

**Fix the cause, in the narrowest place.** Likely options, chosen by what the observation shows:
- the lifted row is drawn from the wrong position: fix it through the feedback plugin's configuration or the row's classes, so the lifted row follows the pointer from the first frame;
- an extra copy of the row is rendered by the library: configure the plugin that renders it, as `dropAnimation: null` did for the drop, instead of hiding it with CSS.
Hiding the element with CSS is rejected: it works against the library's own state and would leave the element alive.

**Test in a real browser.** The component tests mock the drag library because jsdom has no layout, so they cannot catch this. The check is a Playwright run against a scratch instance (the repo's usual local setup, see rss-9qo): drag a post to a new place with the page scrolled and not scrolled, sample the page during the drag, and assert that exactly one element with the post's buttons is drawn inside the list area, none outside the list, and that the placeholder is in the list. It runs before the fix (to see it fail) and after (to see it pass). It is a scratch script, not a committed test, since the repo has no browser test setup.

## Risks / Trade-offs

- [The assumption about what the menu is turns out wrong] → The reproduction is the first task and the design is updated before any fix; if the element is not part of the drag at all (for example a page header), the proposal is corrected and the user is asked.
- [A fix changes the lifted look the spec requires] → The check also asserts the lifted post is still visible, raised and following the pointer, and the existing jsdom tests for move buttons, cancel and announcements must still pass.
- [Other drag paths share the code: keyboard grab, Escape, touch] → The check covers a keyboard move and Escape as well.

## Finding (task 1.1)

The element is the library's lifted row: an `<li class="… relative z-10 …" popover>` that the library puts in the top layer. It did not reproduce on a scratch instance without a Content-Security-Policy. With the production policy (`style-src 'self'`, sent by Caddy in `docker/run.sh`) it did: the lifted `<li>` was `position: absolute`, 258 px wide, at the top-left of the viewport (x 99, y 12), and it followed the pointer from there. Cause: the library injects its rules for the lifted row (`position: fixed`, `top/left/width` from `--dnd-*` variables) as a `<style>` element, which `style-src 'self'` blocks, so only the inline variables applied.

Fix: the library's rules are copied unchanged into `resources/css/app.css` (as was done for Inertia's progress bar), so nothing is injected. Verified with the same run under the production policy: the lifted row is `position: fixed`, 672 px wide, inside the list, follows the pointer; Escape, move buttons, Undo, "Order saved" and the order after a reload behave as before. The `feedback: "none"` option was tried and rejected: it stops the row from being dragged at all.
