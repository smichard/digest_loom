# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: Default dark page background is unchanged`
- TO: `### Requirement: Default dark page background is the Digest Loom dark page colour`

- FROM: `### Requirement: Default dark surfaces are unchanged`
- TO: `### Requirement: Default dark surfaces are the Digest Loom dark palette`

## MODIFIED Requirements

### Requirement: Default dark page background is the Digest Loom dark page colour
When `APP_DARK_BACKGROUND` is unset or empty, and no dark background was saved on the settings page, the dark theme's page background SHALL be `#101B20`, the page colour of the Digest Loom dark palette. Earlier releases used Tailwind `gray-900` (about `#101828`).

#### Scenario: Unset
- **WHEN** `APP_DARK_BACKGROUND` is not set, no dark background is saved and the dark theme is active
- **THEN** the page background is `#101B20`

### Requirement: Default dark surfaces are the Digest Loom dark palette
When `APP_DARK_BACKGROUND` is unset, empty or invalid, and no valid dark background was saved, every dark-theme surface (the sidebar, toolbar, cards, rows, controls, dialogs, the drawer and the flip view) SHALL use the Digest Loom dark palette: surface `#1C2B31`, accent `#71D2C7`, accent background `#244B4B`, primary text `#EDF4F1`, and the borders and hover surfaces derived from it.

#### Scenario: Unset
- **WHEN** `APP_DARK_BACKGROUND` is not set and the dark theme is active
- **THEN** the page, sidebar, post hover, controls and flip view render with the Digest Loom dark palette

### Requirement: Dark surfaces follow the configured dark background
When a valid `APP_DARK_BACKGROUND` is set, or a valid dark background is saved on the settings page, and the dark theme is active, every dark-theme background, border and divider on every screen (the sidebar, toolbar, bottom navigation, cards, rows, controls, dialogs, sheets and drawers, and the list, card, grid, compact and flip views) SHALL use the configured colour or a shade derived from it, instead of the default Digest Loom dark palette. The accent, text and status colours of the palette are unchanged, and text on the derived surfaces keeps the contrast the design system requires. No other environment variable is needed.

#### Scenario: Post hover follows the colour
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"`, the dark theme is active, and the pointer hovers over a post
- **THEN** the post's hover background and border are teal shades derived from `#006b6b`, not the default palette

#### Scenario: Sidebar follows the colour
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"` and the dark theme is active
- **THEN** the sidebar background is a teal shade derived from `#006b6b`, and the search input, active filter and active view button use derived shades too

#### Scenario: Mobile navigation follows the colour
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"`, the dark theme is active and the page is shown at phone width
- **THEN** the header, the bottom navigation and the filter sheet use the colour or derived shades

#### Scenario: Flip view follows the colour
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"`, the dark theme is active, and the flip view is open
- **THEN** the flip page background, menu drawer, navigation buttons and tile placeholders use the colour or derived shades, not the default palette
