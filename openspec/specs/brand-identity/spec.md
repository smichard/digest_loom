# brand-identity Specification

## Purpose
Defines how the application presents the Digest Loom brand: its name and tagline, its logo in light and dark variants, its icons and social image, and the absence of the earlier RSS branding.

## Requirements

### Requirement: The product is named Digest Loom
The user interface, the page titles and the default of `APP_NAME` SHALL use the name "Digest Loom", written as supplied in the brand asset kit. The tagline "Curate what matters." SHALL appear on the login page and in the page description of the application shell. An operator's own `APP_NAME` SHALL still replace the name in titles and mail.

#### Scenario: Default name
- **WHEN** `APP_NAME` is not set and a page is opened
- **THEN** the page title and the brand shown in the interface read "Digest Loom"

#### Scenario: Login page
- **WHEN** a signed-out visitor opens the login page
- **THEN** it shows the Digest Loom logo, the name and the tagline "Curate what matters."

#### Scenario: Operator name
- **WHEN** `APP_NAME` is set to another value
- **THEN** page titles use that value, and the logo files are unchanged

### Requirement: The supplied logo is used as shipped
The application SHALL show the logo only from the SVG files of the brand asset kit and SHALL NOT recreate or redraw it. The shipped files SHALL be byte-identical to the kit's, so the corrected overlapping-pages mark, with no overhanging segment on the lower outline, is what users see.

#### Scenario: Files match the kit
- **WHEN** the logo files in the application are compared with the kit's files
- **THEN** each is byte-identical to its kit original

#### Scenario: Compact use
- **WHEN** the mobile header shows the logo
- **THEN** it shows the kit's logo at a size where the mark is not clipped or distorted

### Requirement: Logo variants follow the theme
The logo variant shown SHALL follow the active theme: the kit's light-surface variant on light surfaces and its dark-surface variant on dark surfaces, for the system, light and dark themes and for a configured dark background, on the sidebar, the mobile header, the drawer and the login page.

#### Scenario: Variant follows the theme
- **WHEN** the theme is `dark`, or `system` with a dark browser preference
- **THEN** the sidebar, the mobile header and the login page show the dark-surface logo variant, and in the light theme the light-surface variant

#### Scenario: System change
- **WHEN** the theme is `system` and the browser's preference changes while a page is open
- **THEN** the logo variant changes with it

### Requirement: Icons and social image come from the kit
The favicon, the touch and app icons and the social sharing image of the kit SHALL replace the earlier RSS icons. The page head SHALL reference the favicon and the touch icon, and the application shell SHALL carry Open Graph and Twitter tags with the kit's social image. The old `rss-32` and `rss-128` icons SHALL NOT be shipped or referenced.

#### Scenario: Head icons
- **WHEN** any page of the application is loaded
- **THEN** its head links the kit's favicon and touch icon, and no request is made for the earlier RSS icons

#### Scenario: Link preview
- **WHEN** a link to the application's address is shared
- **THEN** the page's Open Graph and Twitter tags name Digest Loom, its tagline and the kit's social image

### Requirement: No RSS-application branding remains
Product-facing text, titles, logos and icons SHALL NOT present the application as "RSS" or use the earlier RSS marks. The words RSS and Atom MAY still appear where they name the feed format or a feature, such as adding RSS feeds or the starred posts RSS feed.

#### Scenario: Interface sweep
- **WHEN** every screen is opened in both themes and at desktop and phone width
- **THEN** none shows the earlier RSS logo, icon or an application name other than Digest Loom (or the operator's `APP_NAME`)

#### Scenario: Format wording stays
- **WHEN** the user opens the feed settings or the starred posts feed link
- **THEN** wording that names RSS as a format is unchanged
