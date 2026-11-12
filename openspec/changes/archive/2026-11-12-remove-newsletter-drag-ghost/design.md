# Design

## Context

`SortableItems.vue` wraps its rows in the drag library's `DragDropProvider` (`@dnd-kit/vue` 0.5.3) with the default plugins. While a row is dragged, the library lifts the row into the browser's top layer and moves it with the pointer (its "feedback"). On a drop the default feedback plays a drop animation: it flies the lifted copy to where the placeholder is. Right after the drop, `onDragEnd` bumps `listKey`, which rebuilds the whole `<ol>` from the component's own order, because the library has moved DOM nodes itself. See proposal.md for the observed behavior.

The likely cause, from that observation: the animation's target row is replaced by the rebuild, so the lifted copy, which carries the row's buttons, is left drawn at the wrong place (over the heading above the list, in the scratch run) until the animation ends. This is a conclusion from the frames, not yet proven by changing the code; the first task confirms it.

## Goals / Non-Goals

**Goals:**
- No copy of a dropped post, or of its controls, is drawn after a drop.
- Every other drag behavior stays exactly as it is.

**Non-Goals:**
- Replacing the library, changing the rebuild of the list, or restyling the lifted look.

## Decisions

**Turn off the drop animation instead of fighting it.** The library's feedback plugin accepts `dropAnimation: null` ("no animation"). The provider is given the library's default plugins with the feedback plugin configured that way, so the post lands in its place at once, which also matches the spec's "reorder the list at once". Alternative: keep the animation and stop rebuilding the list with `listKey`. Rejected: the rebuild exists on purpose (the library moves DOM nodes itself) and changing it risks the order, focus and cancel behavior that works. Alternative: hide the lifted copy with CSS after the drop. Rejected: it works against the library's own state and would leave the animation running underneath.

**Fallback if that does not remove it.** If the browser check still shows a copy after turning the animation off, the next step is to find which element it is (the lifted row in the top layer, or something rendered next to it) with the same frame sampling before choosing another fix. No speculative second change is planned.

**Test in a real browser.** The component tests mock the drag library because jsdom has no layout, so they cannot catch this. The check is a Playwright run against a scratch instance (the repo's usual local setup): drag a post to a new place with the page scrolled, sample the page every 80 ms for half a second after the drop, and assert that exactly one element for the post exists, none of them in the top layer, and that no element with the post's buttons lies outside the list. It runs before the fix (to see it fail) and after (to see it pass). It is a scratch script, not a committed test, since the repo has no browser test setup.

## Risks / Trade-offs

- [The drop loses its smooth settle] → Accepted: the owner asked for the extra element to go, and an instant drop is what the spec says.
- [Other drag paths use the same animation: keyboard moves and a cancelled drag] → The check covers a keyboard move and Escape as well, and the existing jsdom tests for the move buttons, cancel and announcements must still pass.
- [A different Chromium or Safari draws the copy differently] → The cause is the library's animation, which is browser independent; the check uses the project's usual Chromium, and the fallback above covers a surprise.
