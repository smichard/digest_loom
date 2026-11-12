# Proposal

## Why

In the toolbar above the posts, the time filter (All, 24 h, 7 days, 30 days) does not stay on one line: "7 days" and "30 days" break into two lines, which makes the filter about twice as tall as the search field and the view selector next to it (see `openspec_screenshot/filter.png` and `openspec_screenshot/filter_2.png`). The three controls of the row should look like one family at the same height.

## What Changes

- **One line per option.** Each option of the time filter stays on a single line ("7 days", "30 days"), however narrow the room is.
- **A bit larger, same height as its neighbours.** The time filter's text is a little larger and its height equals the search field's and the view selector's, so the three line up in the toolbar.
- **Flip drawer: icons spread, same height.** In the flip view's drawer (see `openspec_screenshot/flip_view_filter.png`) the five view icons share the drawer's full width in equal parts, so the selector lines up with the search field and the time filter, and the three stacked controls are exactly the same height.
- **Nothing else changes.** The filter's options, addresses, selected state, the search field, the view selector, the toolbar's order, the phone sheet and the flip drawer keep their behavior.

Recorded assumptions (not asked, to keep the change small):
- The row is the desktop toolbar and the same control is also used in the flip drawer; both get the one-line, same-height treatment, since it is one component. The drawer additionally gets the evenly spread view icons; to fit "30 days" on one line in the narrow drawer its options may get less horizontal padding (labels unchanged). The phone sheet (`FilterSheet.vue`) is not part of this change unless the check shows the same wrapping there.
- "A bit larger" means the text size goes from the small size to the base size used by the search field; the first task checks that this makes the heights equal, and if not, sets the height explicitly instead of guessing at padding.
- When the toolbar is too narrow for all three controls, the row keeps wrapping to a second line as it does now; the filter itself never wraps.

Out of scope: restyling the filter, changing its options or labels, and the view selector and search field themselves.

## Capabilities

### New Capabilities
<!-- None -->

### Modified Capabilities
- `app-shell`: the time filter is one line per option and as tall as the search field and the view selector.
- `post-flip-view`: in the drawer the view selector's icons span the full width and the selector, search field and time filter are equally tall.

## Impact

- Frontend: `resources/js/Parts/PostsToolbar.vue` (the time filter's classes, drawer classes) and `resources/js/Parts/FormatSelector.vue` (a full-width mode for the drawer). No backend, data, mail or documentation change.
- Tests: no jsdom test can see layout; the check is a real-browser measurement of the three controls' heights.
