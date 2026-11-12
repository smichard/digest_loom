# ui-theme Specification

## Purpose
Defines how the web UI chooses between its light and dark colour schemes and how an operator configures that choice for an instance.

## Requirements

### Requirement: Theme is configurable via APP_THEME
The application SHALL read the UI theme from the `APP_THEME` environment variable, settable in the `.env` file or as a container environment variable. It SHALL accept exactly one of `system`, `dark` or `light`. Only one theme is in effect at a time.

#### Scenario: Set in .env
- **WHEN** `.env` contains `APP_THEME=dark` and the app is served
- **THEN** every page renders with the dark theme

#### Scenario: Set as container environment variable
- **WHEN** the Docker container is started with `APP_THEME=light` in its environment
- **THEN** every page renders with the light theme

### Requirement: Default theme follows the system
When `APP_THEME` is unset or `system`, the UI SHALL use the dark theme if the browser reports a dark colour-scheme preference and the light theme otherwise, matching the behaviour before this change.

#### Scenario: Unset with dark OS preference
- **WHEN** `APP_THEME` is not set and the browser prefers a dark colour scheme
- **THEN** the UI renders with the dark theme

#### Scenario: System with light OS preference
- **WHEN** `APP_THEME=system` and the browser prefers a light colour scheme
- **THEN** the UI renders with the light theme

### Requirement: Forced dark theme
When `APP_THEME` is `dark`, the UI SHALL render with the dark theme regardless of the browser's colour-scheme preference.

#### Scenario: Dark forced on light OS
- **WHEN** `APP_THEME=dark` and the browser prefers a light colour scheme
- **THEN** the UI renders with the dark theme

### Requirement: Forced light theme
When `APP_THEME` is `light`, the UI SHALL render with the light theme regardless of the browser's colour-scheme preference.

#### Scenario: Light forced on dark OS
- **WHEN** `APP_THEME=light` and the browser prefers a dark colour scheme
- **THEN** the UI renders with the light theme

### Requirement: Invalid values fall back to system
The application SHALL treat the value case-insensitively and ignore surrounding whitespace. Any other value, including an empty string or a combination such as `dark,light`, SHALL be treated as `system` and MUST NOT cause an error page.

#### Scenario: Mixed case value
- **WHEN** `APP_THEME=Dark`
- **THEN** the UI renders with the dark theme

#### Scenario: Unknown value
- **WHEN** `APP_THEME=blue`
- **THEN** the page loads successfully and the UI follows the browser's colour-scheme preference

#### Scenario: Multiple values supplied
- **WHEN** `APP_THEME=dark,light`
- **THEN** the page loads successfully and the UI follows the browser's colour-scheme preference

### Requirement: Theme applied on first render
The configured theme SHALL be present in the initial server-rendered HTML so the page does not briefly display the other theme before scripts run.

#### Scenario: Initial HTML carries theme
- **WHEN** a page is requested with `APP_THEME=dark`
- **THEN** the returned HTML document already indicates the dark theme on its root element without relying on client-side script

### Requirement: Dark page background is configurable via APP_DARK_BACKGROUND
The application SHALL read the dark theme's page background colour from the `APP_DARK_BACKGROUND` environment variable, settable in the `.env` file or as a container environment variable. The value SHALL be a hex colour in `#rgb` or `#rrggbb` form, case-insensitive, with the leading `#` optional and surrounding whitespace ignored.

#### Scenario: Set in .env
- **WHEN** `.env` contains `APP_DARK_BACKGROUND="#000000"` and a page is shown with the dark theme active
- **THEN** the page background is `#000000`

#### Scenario: Set as container environment variable
- **WHEN** the Docker container is started with `APP_DARK_BACKGROUND=#1a1a2e` in its environment and a page is shown with the dark theme active
- **THEN** the page background is `#1a1a2e`

#### Scenario: Short form and no leading hash
- **WHEN** `APP_DARK_BACKGROUND` is `000` or `#FFF` or ` 123abc `
- **THEN** the dark page background is `#000`, `#fff` or `#123abc` respectively

### Requirement: Default dark page background is the Digest Loom dark page colour
When `APP_DARK_BACKGROUND` is unset or empty, and no dark background was saved on the settings page, the dark theme's page background SHALL be `#101B20`, the page colour of the Digest Loom dark palette. Earlier releases used Tailwind `gray-900` (about `#101828`).

#### Scenario: Unset
- **WHEN** `APP_DARK_BACKGROUND` is not set, no dark background is saved and the dark theme is active
- **THEN** the page background is `#101B20`

### Requirement: Invalid dark page background falls back to the default
When `APP_DARK_BACKGROUND` is not a valid hex colour as defined above, the application SHALL ignore it, use the default dark page background, and still render the page normally. The configured value SHALL never be written into the page unvalidated.

#### Scenario: Not a hex colour
- **WHEN** `APP_DARK_BACKGROUND` is `blue`, `#12345`, `#gggggg`, `rgb(0,0,0)` or `#000;color:red`
- **THEN** the page loads successfully with the default dark page background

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

### Requirement: Derived shades keep the existing contrast steps
Derived shades SHALL keep the same light/dark ordering as the default palette. The sidebar and hover surfaces SHALL be lighter than the page, borders and active controls lighter than those surfaces, and the flip page darker than the main page. The configured colour SHALL be used unchanged as the main page background.

#### Scenario: Ordering of shades
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"` and the dark theme is active
- **THEN** the main page background is exactly `#006b6b`, the sidebar is lighter than it, the post hover border is lighter than the sidebar, and the flip page background is darker than `#006b6b`

### Requirement: Default dark surfaces are the Digest Loom dark palette
When `APP_DARK_BACKGROUND` is unset, empty or invalid, and no valid dark background was saved, every dark-theme surface (the sidebar, toolbar, cards, rows, controls, dialogs, the drawer and the flip view) SHALL use the Digest Loom dark palette: surface `#1C2B31`, accent `#71D2C7`, accent background `#244B4B`, primary text `#EDF4F1`, and the borders and hover surfaces derived from it.

#### Scenario: Unset
- **WHEN** `APP_DARK_BACKGROUND` is not set and the dark theme is active
- **THEN** the page, sidebar, post hover, controls and flip view render with the Digest Loom dark palette

### Requirement: Configured dark background does not affect light theme, text or content colours
The configured colour SHALL have no visible effect while the light theme is active. It SHALL NOT change text colours, black divider lines, feed colours or post images.

#### Scenario: Light theme active
- **WHEN** `APP_THEME=light` (or `system` on a browser that prefers light) and `APP_DARK_BACKGROUND="#006b6b"`
- **THEN** the page looks the same as without `APP_DARK_BACKGROUND`

#### Scenario: Text and feed colours unchanged
- **WHEN** `APP_DARK_BACKGROUND="#006b6b"` and the dark theme is active
- **THEN** text colours and feed-coloured flip tiles are the same as without `APP_DARK_BACKGROUND`

### Requirement: Saved theme overrides APP_THEME
A theme saved on the settings page SHALL take precedence over `APP_THEME`. Without a saved theme, `APP_THEME` SHALL apply as before. The saved theme SHALL be present in the initial server-rendered HTML, like the environment theme.

#### Scenario: Saved theme wins
- **WHEN** `APP_THEME=dark` is set and `Light` was saved on the settings page
- **THEN** every page renders with the light theme

#### Scenario: Nothing saved
- **WHEN** no theme was saved and `APP_THEME=dark` is set
- **THEN** every page renders with the dark theme

#### Scenario: System saved
- **WHEN** `System` was saved and the browser prefers a dark colour scheme
- **THEN** the UI renders with the dark theme, regardless of `APP_THEME`

### Requirement: Saved dark background overrides APP_DARK_BACKGROUND
A dark background colour saved on the settings page SHALL take precedence over `APP_DARK_BACKGROUND` for the dark page background and every dark surface derived from it. Without a saved colour, `APP_DARK_BACKGROUND` and then the built-in default SHALL apply as before.

#### Scenario: Saved colour wins
- **WHEN** `APP_DARK_BACKGROUND=#101828` is set and `#000000` was saved on the settings page
- **THEN** pages shown with the dark theme have the background `#000000` and surfaces derived from it

#### Scenario: Saved colour removed
- **WHEN** the saved colour is reset to the default and `APP_DARK_BACKGROUND` is unset
- **THEN** pages shown with the dark theme use the built-in default background
