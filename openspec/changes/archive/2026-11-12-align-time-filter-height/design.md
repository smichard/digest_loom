# Design

## Context

`PostsToolbar.vue` lays out the search field, the time filter and the view selector as a flex row that wraps (`flex flex-wrap items-center`). The search field is a text input with `py-1.5` and the base text size. The view selector is a row of icon buttons with `py-1.5`. The time filter is a flex group of `Link`s, each `flex-1 px-3 py-1.5 text-sm`, inside a bordered, rounded box. Nothing stops the group from being squeezed, so in the screenshots "7 days" and "30 days" break after the number, and the group becomes about twice as tall as the other two. At `text-sm` its line height is also smaller than the search field's, so even with one line it would be a little shorter than the neighbours.

## Goals / Non-Goals

**Goals:**
- Every option on one line, at any width.
- The time filter's outer height equals the search field's and the view selector's.

**Non-Goals:**
- Changing the options, their labels or their behavior, or restyling the three controls.

## Decisions

**Stop the wrapping where it happens: `whitespace-nowrap` on the options and no shrinking of the group (`shrink-0`).** The group keeps its natural width, and the toolbar's existing `flex-wrap` moves a control to the next line when the row is too narrow, as it does today. Alternative: shorten the labels ("7 d"). Rejected: it changes the wording nobody asked to change.

**Larger text, then measure.** The options use the base text size (the search field's) instead of `text-sm`. Then the three heights are measured in a browser. If they differ by even a pixel (borders and line heights are not guaranteed to add up the same way), the three controls get the same explicit minimum height instead of tuning padding by eye. Alternative: set one height token on all three up front. Rejected as a first step: it touches the search field and view selector, which only need touching if the measurement says so.

Measured at 1280 px: after the text change the search field and the filter were both 38 px, but the view selector was 34 px. All three therefore get `md:min-h-[2.375rem]` (38 px), which makes them 38 px in the bar and in the drawer. The minimum height starts at `md` so the deliberate 44 px phone rule for inputs and buttons still applies below it; it is a minimum, so larger user text sizes are not clipped.

**One component, one treatment.** The flip drawer stacks the same markup with `w-full`; the options are `flex-1`, so they share the width and stay on one line. The phone sheet is a separate component and is only looked at, not changed. It wraps the same `PostsToolbar`, so the one-line rule reaches it too; that comes from the shared component, not from a separate phone change. Its heights stay mixed (search 44 px, filter 38 px, view 46 px at 600 px width) because the phone 44 px rule for inputs and buttons is kept; only the desktop toolbar and the drawer are in this change.

**Drawer: stretch the view selector with a prop.** `FormatSelector` gets a `block` mode (group `w-full`, each button `flex-1` with the icon centred); the drawer passes it, the bar does not. In the drawer the filter options also get less horizontal padding (`px-1`) so four options fit at the larger size; labels stay. The equal-height rule uses `min-height`, not a fixed height, so larger user text sizes are not clipped.

## Risks / Trade-offs

- [Larger text makes the group wider, so the toolbar wraps earlier at mid widths] → The check looks at 1280 px and 1024 px (where the sidebar takes its share) and at a wide screen, and the wrapping falls back to the existing behavior.
- [The drawer is narrow and four options at the larger size may not fit on one line] → The check opens the flip drawer; if it does not fit, the drawer keeps the small text and the change is recorded here.
- [Light and dark themes] → Only size and wrapping change, not colors; the check looks at both because the screenshots show both.
