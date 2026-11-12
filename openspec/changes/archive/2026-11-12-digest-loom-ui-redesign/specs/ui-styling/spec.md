# Spec Delta

## MODIFIED Requirements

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
