# Design

## Context

`newsletter/layout.blade.php` already receives `$wide` (set for the `Grid` layout) and uses it only to drop `max-w-3xl` on `<main>`. The brand header and footer partials hard-code an inner container of `mx-auto max-w-5xl px-4`, which is why they stay narrow while the grid is full width. The author partial separates its icons with `gap-x-1` and each icon is a 44 px square (`size-11`) around a ~20 px glyph, so the visible gap is the 4 px gap plus the glyph's inner padding on both sides. `LayoutPicker.vue` is shared by the Favorites menu (four options) and the Newsletter design menu (three) and lays them out as `grid max-w-md grid-cols-3`.

## Goals / Non-Goals

**Goals:**
- Header and footer line up with the content in the `Grid` layout, and only there.
- One fix for both pickers.

**Non-Goals:**
- No change to the header image variant of the page top (a header image is already full width).
- No new footer content or second footer logo.

## Decisions

**Reuse `$wide` for header and footer.** The layout passes `$wide` to both partials; when set, they use `max-w-none` in place of `max-w-5xl`, keeping `px-4`, which matches `<main>`'s padding so the edges align. *Alternative:* a separate flag; rejected because header, footer and content must always follow the same decision.

**Halve the icon gap with a negative margin on the RSS link.** The RSS link gets a negative start margin of about half the current visible gap (starting value `-ml-3`, tuned in the browser), the `gap-x-1` and the 44 px targets stay. *Alternative:* shrink the targets to 32 px; rejected, the targets would fall below 44 px. The two targets may overlap by a few pixels; the later icon wins the overlap, which is acceptable at that size.

**Wrapping picker: flex-wrap with fixed-width options.** Replace `grid grid-cols-3` with `flex flex-wrap gap-3`, and give each option a fixed width (starting value `w-24`) so four fit in `max-w-md` (4 × 96 + 3 × 12 = 420 px of 448 px) and the icons no longer scale with the container. *Alternative:* `grid-cols-[repeat(auto-fill,minmax(…))]`, which still stretches options to fill the row; rejected because the request is a fixed size that wraps.

## Risks / Trade-offs

- [Overlapping tap targets of the two icons] → keep the overlap small; check in the browser that each icon is still clickable on its own.
- [Fixed option width may look small or large compared to today's three-column icons] → tune the width in the browser; the icon SVG scales with its box.
- [Header controls at the far right on very wide screens are far from the logo] → accepted; it is the requested layout.
