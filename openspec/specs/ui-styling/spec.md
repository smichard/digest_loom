# ui-styling Specification

## Purpose
Defines how an operator or developer customises the web UI's fonts, colours and component details through one dedicated stylesheet, and how fonts are served without third-party requests.

## Requirements

### Requirement: Custom stylesheet loads last
The application SHALL provide a dedicated custom stylesheet that is the last stylesheet imported into the app's main stylesheet, so that its rules and token values take precedence over the framework defaults and the app's own base styles. The file SHALL begin with a comment that explains its purpose.

#### Scenario: Custom rule overrides a default
- **WHEN** the custom stylesheet sets a value that differs from the framework default for an element
- **THEN** that element renders with the custom value in both the development server and the production build

#### Scenario: Production build includes custom styles
- **WHEN** the frontend is built for production
- **THEN** the build succeeds and the minified stylesheet contains the custom styles

#### Scenario: Existing screens keep working
- **WHEN** the feed list, flip view, settings and sign-in pages are opened after the custom stylesheet is added
- **THEN** each page renders without broken layout or missing styles

### Requirement: Design tokens in one place
The application SHALL define its design tokens (the base and heading fonts, the page, surface, text, accent, accent background and border colours, the radii and the shadows) in one token stylesheet, taken from the Digest Loom brand asset kit and imported before the custom stylesheet, so that changing a token restyles every component that uses it, and the custom stylesheet, which is still loaded last, can override any of them.

#### Scenario: Accent token changes all uses
- **WHEN** the accent colour token is changed to another colour
- **THEN** every element that uses the accent colour utility renders in the new colour without any other edit

#### Scenario: Font token changes the whole UI
- **WHEN** the base font token is changed to another font family
- **THEN** all text that uses the default sans font renders in that family

#### Scenario: Custom stylesheet overrides a token
- **WHEN** the custom stylesheet sets a different value for the surface token
- **THEN** every surface renders in that value, because the custom stylesheet comes last

### Requirement: Fonts are self-hosted
Fonts used by the UI (Inter for the interface and Source Serif 4 for editorial headings) SHALL be served from files shipped with the application, and the UI SHALL NOT request fonts from any third-party host. Font declarations SHALL use `font-display: swap`, and each font token SHALL end with a fallback stack.

#### Scenario: No external font requests
- **WHEN** any main page is loaded with a clean cache
- **THEN** the font files are requested from the application's own origin, return 200, and no request goes to a third-party font host

#### Scenario: No CSP violation
- **WHEN** a page is loaded with the default content security policy
- **THEN** the browser console shows no violation for the fonts

#### Scenario: Font file unavailable
- **WHEN** a font file fails to load
- **THEN** text renders in the fallback stack and remains readable

### Requirement: Fixed-class overrides without important
Component-level adjustments that design tokens cannot express SHALL be written in the custom stylesheet as plain rules on the component's fixed class, each with a short comment, and SHALL NOT use `!important` unless the exception is documented next to the rule.

#### Scenario: Post title override
- **WHEN** a post card is shown on a mobile-width and a desktop-width viewport
- **THEN** its title carries the letter-spacing set in the custom stylesheet and the card layout is unchanged

### Requirement: Styling guide
The repository documentation SHALL include a guide to customising the styling that covers the load order of the custom stylesheet, how to change tokens, how to add or replace a local font, how to override a fixed component class, and the rule never to edit Tailwind or other vendor files.

#### Scenario: Guide covers every topic
- **WHEN** a developer reads the styling guide
- **THEN** each of the five topics above is addressed with an example
