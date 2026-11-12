# Design

## Context

`TagSelect.vue` renders a `<fieldset>` below the button when open, so it takes space in the table cell. The table is wrapped in `overflow-x-auto`, which also clips vertically, so an `absolute` panel inside the wrapper would be cut off at the bottom row or make the wrapper scroll.

## Goals / Non-Goals

**Goals:**
- The panel floats over the page; nothing moves when it opens or closes.
- Multi-select stays: checkboxes, panel stays open while ticking.
- Keep the existing keyboard and screen-reader behaviour (button with `aria-expanded`/`aria-controls`, `Escape`, labelled group).

**Non-Goals:**
- A new select library, type-ahead search, or changing the chips.
- Arrow-key navigation inside the list (Tab moves through the checkboxes as today).

## Decisions

- **Teleport the panel to `body` with `position: fixed`**, placed from the button's bounding rect when it opens (left edge of the button, just below it, with a minimum width of the button's). This escapes the `overflow-x-auto` clipping without touching `Settings.vue`. Alternative considered: `absolute` inside a `relative` cell, rejected because of the clipping. Alternative: dropping `overflow-x-auto`, rejected because the table needs to scroll sideways on phones (`min-w-[44rem]`).
- **Close on scroll and resize** (window and the table wrapper, capture phase) instead of tracking the button, which keeps the panel from floating away from its row. Clicks inside the panel must not count as "outside": `closeOutside` checks both the root and the teleported panel.
- **Flip upwards** when there is less room below the button than the panel's height, and cap the height with `max-height` and `overflow-y: auto` for long tag lists.
- Panel styling matches the page's raised surfaces (`bg-white dark:bg-dark-page`, border, shadow, `z-index` above the table) in both themes.

## Risks / Trade-offs

- Closing on scroll means a user scrolling while the panel is open has to reopen it. Accepted: simple and predictable.
- A teleported panel is outside the `TagSelect` root for focus and click handling; the outside-click and `Escape` handlers are adapted for it.
