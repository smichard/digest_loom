# Design

## Context

`newsletter/layout.blade.php` wraps the page in a `main` that is `max-w-3xl` unless `$wide` is set, which the favorites page sets for the `Grid` layout. The brand header and footer are separate partials included by the layout, and both centre their content in a `max-w-5xl` column. So in `Grid` the articles fill the page while the chrome stays in a 1024 pixel column.

The author block in `partials/author.blade.php` puts the name and the icon links in a `flex flex-wrap items-center gap-x-1` paragraph. Each icon link is `size-11` (44 by 44 pixels) around a `size-6` (24 pixel) mark, so 10 pixels of padding sit on each side of the mark, plus the 4 pixel gap: the visible gap between the two marks is 24 pixels.

`LayoutPicker.vue` lays its options out in `grid max-w-md grid-cols-3 gap-3`. The Favorites menu has four options, so the fourth wraps to a second row, and on a narrow screen the three columns shrink below the size the icons are drawn for.

## Goals / Non-Goals

**Goals:**
- The grid layout's header and footer line up with the grid's edges.
- The two author icons read as one group.
- The layout picker's options keep their size and wrap instead of shrinking.

**Non-Goals:**
- No change to the narrow layouts' chrome.
- No change to the icon marks, their touch target size or their accessible names.
- No change to the picker's keyboard behaviour or its markup contract.

## Decisions

- **`$wide` is passed to the partials, not read from a global.** The layout already receives `$wide`; it includes the header and footer with `['wide' => $wide ?? false]`, and each partial picks `max-w-none` or `max-w-5xl`. Alternative: a CSS rule keyed on a body class; rejected, because the partials would then depend on a class set elsewhere.
- **`max-w-none` rather than a wider fixed width.** The grid itself has no maximum, so the chrome follows the same rule and the logo and controls sit at the page's padding edges. The header image branch is untouched: it is already full width.
- **`-ml-3` on the RSS link when LinkedIn is shown.** The visible gap is 24 pixels (10 + 4 + 10); a 12 pixel negative start margin halves it, and the 44 pixel touch targets still don't overlap. The margin is only added when both links are rendered, so a lone RSS icon keeps its place.
- **A wrapping row of fixed-width options.** `flex flex-wrap gap-3` with `w-32 shrink-0` per option, and `max-w-md` dropped. Four options need 4 × 128 + 3 × 12 = 548 pixels, which fits the Favorites menu's `max-w-2xl` (672 pixels) column; the Newsletter design menu has three options (408 pixels). At a 360 pixel viewport the column is about 328 pixels, so two options fit per line and the rest wrap at the same size. Alternative: `grid-cols-4`; rejected, because the Newsletter design menu would then leave an empty fourth cell and the options would still shrink on narrow screens.

## Risks / Trade-offs

- [The header's "Get started" button could crowd the logo on a narrow screen] → the header already wraps its right-hand group and hides the wordmark below 360 pixels; the full-width change only removes the outer maximum, so the inner spacing is unchanged.
- [A negative margin could make the two touch targets overlap] → 12 pixels is less than the 20 pixels of padding between the marks, so the targets stay apart and each stays clickable.
- [Four options on one line could overflow a narrow Favorites column] → the row wraps; the check at 360 pixels covers it.
