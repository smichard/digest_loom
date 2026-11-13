# Proposal

## Why

In Settings → Digest, the teal focus ring of the Name field is cut off on its left side, because the table sits in a scroll container (`overflow-x-auto`) that clips anything drawn outside its edge. Also, the table's columns change width as tags are chosen: the chips of the Tags column widen it, so the other columns shift and the layout jumps.

## What Changes

- Add left space between the digest table and its container so the focus ring of the Name field shows in full.
- Give the digest table fixed column widths, so choosing or removing tags only wraps or unwraps the chips inside the Tags column and never resizes the other columns.

## Capabilities

### New Capabilities

### Modified Capabilities
- `email-digest`: the Digest menu table keeps its column widths when tags are added or removed, and shows the focus ring of every field in full.

## Impact

- `resources/js/Pages/Settings.vue`: markup and classes of the digest table only (wrapper, `<colgroup>`/header widths, Name cell).
- `resources/js/Parts/TagSelect.vue`: its `min-w-40` root may need to follow the column width.
- No backend, API, data or dependency changes.
