# Design

## Context

The digest table in `Settings.vue` is wrapped in `div.relative.overflow-x-auto` so it scrolls sideways on narrow screens. Any non-visible `overflow` also clips the other axis and anything drawn outside the box. The focus ring is a 2px outline with a 2px offset (`app.css`), so it reaches 4px outside the Name input; the input is flush with the container's left edge, so the ring is cut there.

The table is `w-full min-w-[44rem]` with automatic layout. Column widths then follow the content, and the chips in `TagSelect` (`flex-wrap`, in a `min-w-40` root) report a wide max-content width, so adding tags widens the Tags column and squeezes or shifts the others.

## Goals / Non-Goals

**Goals:**
- The Name field's focus ring is fully visible.
- Column widths do not depend on the chosen tags.

**Non-Goals:**
- No redesign of the table, the tag dropdown or the mobile layout.
- No change to the focus ring style elsewhere.

## Decisions

- **Padding on the container, not the input.** Add `px-2` (8px, more than the ring's 4px reach) to the scroll wrapper. The settings content area has room for it. Alternative: remove the offset from the Name input only; rejected, because it makes that field's ring differ from all other controls.
- **Fixed table layout.** Use `table-fixed` with widths set on the header cells: Name `w-40`, When `w-64`, Tags takes the remaining space (no width), AI summary `w-20`, On `w-12`, Delete `w-16`. Alternative: cap the chips list with `max-w`; rejected, because auto layout still resizes columns as content changes. With `table-fixed`, the chips wrap inside the Tags cell, so only the row height changes.
- **`min-w` of the table.** Raised from 44rem to 46rem, the least that keeps the Tags column usable. The fixed columns add up to 608px, so 44rem would leave Tags 96px, less than its own "Choose tags" button (101px); at 46rem it keeps 128px, and it grows with the window (200px at a 1440px-wide window, 400px at 1920px). The table already scrolled sideways below a 1440px window, so this only lengthens that scroll a little: at a 1280px window 72px are hidden instead of 40px.
- **`TagSelect` root.** `min-w-40` becomes `min-w-0`: the fixed Tags column now sets the width, and a minimum wider than the column would push the chips over the next one.
- Checked in Chromium against the running app at 1024, 1280, 1440 and 1920px wide: with five tags chosen the header cells and the per-row controls keep their widths and positions, and only the row height grows. The weekly row keeps two selects on the first line and the hour on the second, as the risk below allows.

## Risks / Trade-offs

- [Fixed widths could truncate the "When" selects (Weekly shows three selects)] → they already wrap (`flex-wrap`); give the column enough width for two selects per line and check the weekly row.
- [Long chips in a narrow Tags column] → chips wrap onto new lines; row height grows, which is the accepted behavior.
- [Row height still changes when chips wrap] → that is vertical, expected, and not the column resize that was reported.
