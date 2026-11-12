# Proposal

## Why

In the Digest menu, **Choose tags** opens its checkbox list inside the table cell. The list pushes the digest row below it down, so the table jumps while the user picks tags. The picker should behave like a dropdown that floats over the page.

## What Changes

- In `resources/js/Parts/TagSelect.vue`, show the tag checkbox list as a floating dropdown panel under the **Choose tags** button instead of in the flow of the cell. Opening or closing it moves nothing else on the page.
- Several tags can still be chosen: the list keeps its checkboxes and stays open while the user ticks them. The chosen tags still show as removable chips, and no tag still means all home page feeds.
- Keep what works today: the button toggles the panel, a click outside or `Escape` closes it (focus returns to the button), and the button is disabled with "No tags yet" when the user has no tags.
- Observed in the code: the digest table sits in `<div class="relative overflow-x-auto">` (`Settings.vue`). A plain `absolute` panel would be clipped or add a scrollbar there, so the panel needs a position outside that clipping (see design.md).
- No change to what is saved, to the digest's data, or to the server.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `email-digest`: the requirement on the digest row's tag choice states that the list floats over the page without moving the rows.

## Impact

`resources/js/Parts/TagSelect.vue`, possibly a small helper and test in `resources/js/digest.js` / `tests/js/digest.test.js`. `TagSelect` is used only in the Digest menu (`Settings.vue`). No backend, route, dependency or data change.
