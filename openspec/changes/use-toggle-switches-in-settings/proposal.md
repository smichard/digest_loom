# Proposal

## Why

The settings page mixes native checkboxes with one hand-built toggle (auto-advance). Native checkboxes look different per browser and do not read as on/off settings. One consistent toggle switch makes every setting look and behave the same, in both themes.

## What Changes

- Add one shared toggle-switch style: a rounded track with a round knob. Off puts the knob on the left, on slides it to the right.
- Replace every checkbox in the settings page and its sections with the toggle. Their bound values, default states, labels and disabled rules stay as they are.
- Switch the existing auto-advance toggle over to the shared style, so there is only one definition.
- Colours come from the design tokens, so the toggle is readable in the light and the dark theme, including a custom dark background.
- Out of scope: the sign-in page "Stay signed in" checkbox and the tag filter checkboxes in the posts toolbar. They are not settings.

## Capabilities

### New Capabilities

### Modified Capabilities
- `design-system`: add a requirement for the shared toggle switch used for on/off settings.

## Impact

- `resources/css/app.css`: new shared switch class.
- `resources/js/Pages/Settings.vue`, `resources/js/Parts/McpBlock.vue`, `resources/js/Parts/NewsletterSettings.vue`: checkbox markup replaced.
- `tests/js`: a test that no settings file keeps a plain checkbox, plus the contrast test for the toggle colours.
- No backend, API or data changes.
