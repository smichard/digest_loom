# app-shell Specification

## Purpose
Defines the frame around every signed-in screen: the persistent desktop sidebar and top toolbar, the compact mobile header and bottom navigation, the flip view's drawer, and the landmarks and keyboard behavior that make them usable without a pointer.

## Requirements

### Requirement: Desktop shell
At desktop width the interface SHALL show a persistent sidebar on the left, 20 rem wide, a toolbar above the reading area, and the reading area as the only scrolling region. The sidebar SHALL hold the Digest Loom logo, the navigation, the tags and the feeds. On the posts views the toolbar SHALL hold the search field, the time filter and the view selector. Other screens (share list, settings, newsletter, admin) SHALL use the same sidebar and show their own page header in place of the posts toolbar.

#### Scenario: Posts view
- **WHEN** a signed-in user opens `/` at desktop width
- **THEN** the sidebar with logo, navigation, tags and feeds is on the left, the toolbar with search, time filter and view selector is above the posts, and only the posts area scrolls

#### Scenario: Other screen
- **WHEN** the user opens the share list or settings
- **THEN** the same sidebar is shown, the posts toolbar is not, and the page has its own header

#### Scenario: Starred view
- **WHEN** the user opens the starred view
- **THEN** the toolbar shows the view selector but no search field or time filter, as before

#### Scenario: Newsletter sidebar has room
- **WHEN** a user with several sent editions opens the Newsletter page at desktop width
- **THEN** the sidebar is 20 rem wide and each past edition's title, date and Hide or Publish button are laid out without the button crowding the title

### Requirement: Navigation content is unchanged
The navigation SHALL offer the same destinations under the same conditions as before: the posts view, `Starred - N` with the number of starred posts, `Share List - N` while sharing is available, `Newsletter` while newsletters are offered to the user's plan, and `Settings`. It SHALL mark the current destination, and every link SHALL keep its address and query behavior.

#### Scenario: Counts
- **WHEN** seven posts are starred and four are on the share list
- **THEN** the navigation shows `Starred - 7` and `Share List - 4`

#### Scenario: Conditional links
- **WHEN** sharing is turned off or the user's plan has no newsletter
- **THEN** the navigation shows no share list or newsletter link, as before

#### Scenario: Current page
- **WHEN** the user is on the starred view
- **THEN** the starred destination is marked as the current page for assistive technology and visually

### Requirement: Mobile shell
At phone width the interface SHALL show a compact header with the Digest Loom logo and a bottom navigation bar, designed for touch and not scaled down from the desktop shell. The bottom bar SHALL give access to the posts, starred, share list (while available), newsletter (while offered) and settings destinations, and the header and bar SHALL respect the device's safe areas.

#### Scenario: Phone layout
- **WHEN** the posts page is opened at 390 px width
- **THEN** a compact header with the logo and a bottom navigation bar are shown, posts are readable full width cards, and no horizontal scrolling occurs

#### Scenario: Safe areas
- **WHEN** the page is shown on a device with a notch and a home indicator
- **THEN** neither the header nor the bottom bar is covered by them

### Requirement: Mobile search and filters
At phone width, search, the time filter, the view selector, tags and feeds SHALL be reachable from the header through a sheet or an expandable row, and choosing a filter, tag, feed or view SHALL apply it and close the sheet.

#### Scenario: Search and filters on a phone
- **WHEN** the user opens the filter control in the header
- **THEN** the search field, the time filter, the view selector, the tags and the feeds are reachable, and choosing one closes the sheet and applies it

### Requirement: Touch targets
At phone width every interactive element (navigation items, header controls, filter chips, post actions and form controls) SHALL have a hit area of at least 44 × 44 CSS pixels, which MAY be larger than its visible icon or label.

#### Scenario: Measured targets
- **WHEN** the navigation, header controls, filter chips, post actions and form controls are measured at phone width
- **THEN** each hit area is at least 44 × 44 CSS pixels

### Requirement: Flip view keeps its full-viewport frame
In the flip view the mosaic SHALL still fill the whole viewport with no sidebar, toolbar or bottom bar, and the drawer SHALL still contain the navigation, search, time filter, view selector, tags and feeds, as the sidebar content did. Opening it, closing it and its back behavior SHALL be unchanged.

#### Scenario: No chrome
- **WHEN** the flip view is selected
- **THEN** the mosaic spans the full width and height and no shell chrome is shown

#### Scenario: Drawer content
- **WHEN** the user opens the flip drawer
- **THEN** it offers the navigation links, search, time filter, view selector, tags and feeds, styled with the same tokens

### Requirement: Secondary navigation inside screens
Screens that have their own menu, such as the settings menus, SHALL show it inside the content area next to the page (desktop) and as a horizontally scrollable tab row or a select (phone), with the current menu marked, instead of a second sidebar.

#### Scenario: Settings on desktop
- **WHEN** the user opens Settings at desktop width
- **THEN** the global sidebar is shown and the settings menus are listed inside the content area with the current one marked

#### Scenario: Settings on a phone
- **WHEN** the user opens Settings at phone width
- **THEN** the menus are reachable from a tab row or select above the form, and every control meets the touch target size

### Requirement: Landmarks and keyboard access
The shell SHALL expose a skip link to the main content, a labelled navigation landmark, a main landmark and a banner, SHALL keep a logical focus order (skip link, navigation, toolbar, content), SHALL mark the current destination with `aria-current`, and SHALL make the sheet and drawer keyboard operable: focus moves into them when opened, Escape closes them, and focus returns to the control that opened them.

#### Scenario: Skip link
- **WHEN** a keyboard user presses Tab on a freshly loaded page
- **THEN** the first stop is a visible "Skip to content" link that moves focus to the main area

#### Scenario: Sheet focus
- **WHEN** a keyboard user opens the mobile filter sheet and presses Escape
- **THEN** the sheet closes and focus is back on the control that opened it

### Requirement: Navigation behavior is unchanged
The redesign SHALL NOT change any address, query parameter, request or stored setting: the same links lead to the same pages with the same filters, `« Back` links behave as before, and the selected view and its persistence are unchanged.

#### Scenario: Same addresses
- **WHEN** the user picks `7 days` in the toolbar on `/t/Ecosystem`
- **THEN** the page loads as `/t/Ecosystem?since=7d` on page 1, exactly as before the redesign

#### Scenario: View persistence
- **WHEN** the user selects the list view and reloads
- **THEN** the list view is shown again

### Requirement: Time filter matches its neighbours
On the posts views the time filter SHALL show each option (`All`, `24 h`, `7 days`, `30 days`) on a single line, however narrow the toolbar is, and at desktop width the time filter SHALL be exactly as tall as the search field and the view selector beside it. When the toolbar is too narrow for all three controls, a control SHALL move to the next line as a whole, never wrapping the text inside an option.

#### Scenario: One line
- **WHEN** a user opens the posts view at desktop width
- **THEN** `7 days` and `30 days` are each on one line and the time filter is as tall as the search field

#### Scenario: Same height
- **WHEN** the toolbar is measured at desktop width
- **THEN** the search field, the time filter and the view selector have the same height, in the light and the dark theme

#### Scenario: Narrow toolbar
- **WHEN** the toolbar is too narrow for the three controls side by side
- **THEN** a whole control moves to the next line and no option's text breaks across two lines
