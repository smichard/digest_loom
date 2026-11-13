## Why

On a phone, the `System`, `Light` and `Dark` options in Settings → General → Theme show their text at the left edge of each box instead of in the centre. The touch-size rule for radio labels switches them to a flex row, which ignores the existing `text-center`.

## What Changes

- Centre the label text of each theme option, horizontally and vertically, inside its box at phone width.
- No change to desktop layout, the options offered, or how the theme is saved.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `app-settings`: the theme choice in General settings gains a requirement that option labels are centred in their boxes.

## Impact

- `resources/js/Pages/Settings.vue`: the theme option `<label>` classes.
- No API, dependency or data changes.
