# design-system Specification

## Purpose
Defines the shared visual language of the interface: semantic design tokens, the light and dark palettes, typography, iconography, interaction states, accessibility baselines, motion and the reusable component set that every screen is built from.

## Requirements

### Requirement: Semantic design tokens
The application SHALL define its colours, radii, shadows and fonts once, as semantic tokens (for example page, surface, ink, muted ink, accent, accent background, border, focus ring), taken from the brand asset kit's token stylesheet and exposed to Tailwind. Components SHALL use these tokens and SHALL NOT contain raw colour values or palette steps (such as `gray-500`) for their own surfaces, text, borders or accents. Feed colours chosen by the user are data, not tokens, and remain as they are.

#### Scenario: Token change restyles
- **WHEN** the accent token is changed to another colour
- **THEN** every accent-coloured control, link, focus ring and active state renders in the new colour without any other edit

#### Scenario: No scattered colours
- **WHEN** the components, pages and views are scanned for hex colours and raw palette utilities
- **THEN** none is found outside a short, commented allow-list (user feed colours, the logo files, third-party content)

#### Scenario: Operator override
- **WHEN** the custom stylesheet overrides a token
- **THEN** the override wins over the shipped value, because the custom stylesheet is still loaded last

### Requirement: Light and dark palettes
The interface SHALL ship the light and the dark palette of the brand asset kit, and every other token (borders, muted text, hover surfaces, status colours) SHALL be derived so that it follows the same light and dark ordering. If the kit's token stylesheet gives values different from the ones below, the discrepancy SHALL be raised and settled before shipping.

#### Scenario: Light theme
- **WHEN** the light theme is active
- **THEN** the page is `#F7F7F2`, surfaces `#FFFFFF`, primary text `#192B30`, the accent `#167D80` and the accent background `#E0F2EF`

#### Scenario: Dark theme
- **WHEN** the dark theme is active
- **THEN** the page is `#101B20`, surfaces `#1C2B31`, primary text `#EDF4F1`, the accent `#71D2C7` and the accent background `#244B4B`

### Requirement: Themes keep working on the tokens
The theme choice (`system`, `light`, `dark`, the saved choice and `APP_THEME`) SHALL be applied from one place, present in the first server-rendered HTML, and SHALL switch every token for every screen, without per-component dark variants. `system` SHALL follow the browser's preference and update when it changes. A configured dark background SHALL replace the dark page token and derive the dark surface, border and hover tokens as before.

#### Scenario: System switch
- **WHEN** the theme is `system` and the operating system changes between light and dark while a page is open
- **THEN** every visible surface, text and icon changes with it, without a reload

#### Scenario: Forced theme
- **WHEN** the theme is `dark` and the browser prefers light
- **THEN** the interface is dark on every screen

#### Scenario: No flash
- **WHEN** a page is loaded with the dark theme
- **THEN** the first paint is dark, with no light flash before scripts run

### Requirement: Typography
Editorial headings (the page and section titles of the reading area and the article titles in the reading layouts) SHALL use Source Serif 4, and all interface text and controls SHALL use Inter. Both SHALL be served from the application's own origin with `font-display: swap` and a system fallback stack, so text stays readable if a font fails to load.

#### Scenario: Headings and controls
- **WHEN** the posts page is shown
- **THEN** the page title and the article titles are set in Source Serif 4 and the sidebar, toolbar, buttons and metadata in Inter

#### Scenario: Font unavailable
- **WHEN** a font file fails to load
- **THEN** text appears in the fallback stack and nothing overlaps or is cut off

### Requirement: Type scale and readability
The type scale SHALL give a clear hierarchy between headings, body text, metadata and controls, and body text and form fields SHALL be at least 16 px on touch devices, so that browsers do not zoom in on focus.

#### Scenario: Hierarchy
- **WHEN** a post card is shown
- **THEN** its title is the most prominent text, its description is body size and its feed and time are visibly quieter

#### Scenario: Form fields on a phone
- **WHEN** a search or settings field is focused at phone width
- **THEN** its text is at least 16 px and the browser does not zoom the page

### Requirement: Consistent iconography
Icons SHALL come from the Lucide set at consistent sizes and stroke width. A decorative icon SHALL be hidden from assistive technology, and an icon-only control SHALL have an accessible name and a tooltip.

#### Scenario: Icon-only button
- **WHEN** a screen reader reaches the star or share button
- **THEN** it announces a name such as "Star" or "Share", not the icon

#### Scenario: One set
- **WHEN** the interface is scanned for inline icon markup
- **THEN** every icon is a Lucide icon, except the brand logo files

### Requirement: Interactive states
Every interactive component SHALL have visible default, hover, keyboard focus, active and disabled states built from tokens. Keyboard focus SHALL be shown with a ring of at least 2 px and a contrast of at least 3:1 against the adjacent colours, and SHALL never be removed without a replacement. Transitions SHALL be short (at most 200 ms), SHALL NOT move layout, and SHALL be reduced or removed when the user prefers reduced motion.

#### Scenario: Keyboard focus
- **WHEN** a keyboard user tabs through the shell, the toolbar and a post
- **THEN** each focusable element shows the focus ring

#### Scenario: Reduced motion
- **WHEN** the user prefers reduced motion
- **THEN** hover, drawer and page transitions are instant or a plain fade

### Requirement: Contrast meets WCAG 2.2 AA
In both themes, text SHALL have a contrast of at least 4.5:1 against its background (3:1 for large text), and interface component boundaries, icons that carry meaning and focus indicators SHALL have at least 3:1. This SHALL hold for every token pairing that components use, including muted text on surfaces, accent text on accent background and text on hover and selected surfaces, and for derived shades of a configured dark background.

#### Scenario: Token pairs
- **WHEN** every text-on-surface and component pairing of the token set is computed in the light and the dark theme
- **THEN** each meets its ratio

#### Scenario: Configured dark background
- **WHEN** `APP_DARK_BACKGROUND` is a valid colour and the dark theme is active
- **THEN** body text on the derived surfaces still reaches 4.5:1, or the derived shades are adjusted until it does

### Requirement: A shared component set
Application header, sidebar and navigation, buttons and icon buttons, article cards and list rows, search inputs, filter chips and tags, the view selector, feed status indicators, dialogs and menus, form controls and the sharing and editing panels SHALL each be defined once, with a consistent radius, spacing and state treatment, and used by every screen that needs them.

#### Scenario: Same button everywhere
- **WHEN** the settings, share list, newsletter and admin pages are compared
- **THEN** primary, secondary and destructive buttons look and behave the same on each

#### Scenario: Same panel everywhere
- **WHEN** the share list's editing panel and the settings forms are compared
- **THEN** their inputs, labels, helper text and buttons share the same styles

### Requirement: Shared empty, loading and error states
Empty, loading and error states SHALL share one treatment with a clear message and, where one exists, the action that resolves it, without changing the wording the application uses today.

#### Scenario: Empty state
- **WHEN** a view has no posts, no starred posts or no feeds
- **THEN** it shows the shared empty state with the same wording and the same action as before the redesign

#### Scenario: Error state
- **WHEN** a request fails or a feed has an error
- **THEN** the message uses the shared error treatment and its text is unchanged

### Requirement: Public and sign-in pages share the tokens
The login page and the public newsletter pages, which load the application stylesheet, SHALL use the same tokens, fonts and component styles, in both themes, while keeping their own behavior and the script-free public pages.

#### Scenario: Public page
- **WHEN** a public newsletter page is opened in the dark theme
- **THEN** it uses the dark tokens and Inter and Source Serif 4, and still runs without any script
