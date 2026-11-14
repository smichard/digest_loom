## MODIFIED Requirements

### Requirement: Public pages use the application's styling
Overview, edition and sign-up pages SHALL load the application's stylesheet including the custom stylesheet, so an operator's overrides restyle them. Reading, subscribing and every link SHALL work with scripts blocked; the only script is the theme switch's, loaded from the site itself. They SHALL be usable on a phone and with the keyboard, with labelled form fields, visible focus and sufficient contrast.

#### Scenario: Custom styles
- **WHEN** the custom stylesheet sets another accent colour
- **THEN** the public pages use it

#### Scenario: Keyboard
- **WHEN** a visitor tabs through the overview page
- **THEN** focus reaches the theme switch, the email field, the button and each edition link in order, each with a visible focus outline

#### Scenario: No scripts
- **WHEN** a visitor opens the overview page with scripts blocked
- **THEN** the page and the sign-up form work, the theme switch is not shown, and the operator's theme applies

## ADDED Requirements

### Requirement: Visitors can switch between light and dark
The overview page, every edition page and the sign-up page SHALL offer a control that switches the page between the light and the dark theme. It SHALL be reachable by keyboard with a visible focus outline, and have an accessible name that says which theme it switches to. Without a choice, the operator's theme (`APP_THEME` or the saved theme) SHALL apply, including `system`. The choice SHALL apply at once and SHALL NOT change any setting on the server.

#### Scenario: Switch
- **WHEN** a visitor on the overview page in the light theme activates the control
- **THEN** the page is dark at once, and the control now offers the light theme

#### Scenario: Operator default
- **WHEN** a visitor who never used the control opens a page while the operator's theme is `dark`
- **THEN** the page is dark and the control offers the light theme

#### Scenario: System default
- **WHEN** the operator's theme is `system`, the browser prefers dark, and the visitor never used the control
- **THEN** the page is dark and the control offers the light theme

#### Scenario: Keyboard
- **WHEN** a visitor focuses the control and presses Enter or Space
- **THEN** the theme switches and focus stays on the control

#### Scenario: Logo follows
- **WHEN** the visitor switches to dark
- **THEN** the brand header and footer show the dark-surface logo variant

### Requirement: The visitor's theme choice is remembered
The visitor's choice SHALL be kept in the browser, used on later visits to every public newsletter page, and applied before the page is first painted, so the other theme does not flash.

#### Scenario: Remembered across pages
- **WHEN** a visitor chose dark on the overview page and opens an edition page
- **THEN** the edition page is dark from its first paint

#### Scenario: Storage unavailable
- **WHEN** the browser refuses to store the choice
- **THEN** the page still switches for the current visit and nothing breaks

### Requirement: A switched theme leaves the edition's content as sent
On the edition page the theme SHALL change the page around the content (background, text, header, footer, links and the box's frame), and SHALL NOT recolour the edition's own content, which stays as sent and stays readable.

#### Scenario: Dark edition page
- **WHEN** a visitor switches an edition page to dark
- **THEN** the page around the content is dark, the content box keeps the colours it was sent with, and its text stays readable
