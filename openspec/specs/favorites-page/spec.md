# favorites-page Specification

## Purpose
Lets an account owner publish their starred articles on a public page that looks like the newsletter overview page, with the layout and an optional public RSS feed chosen in a settings menu.

## Requirements

### Requirement: The Favorites menu holds the page settings
The settings page SHALL have a `Favorites` menu, directly below `Feeds`, for every account. It SHALL contain, top to bottom: the switch that publishes the page with the page's address, the layout choice, and the switch that publishes the RSS feed with the feed's address. The two switches SHALL be usable independently of each other. On a plan without the page the switches and the layout choice SHALL be replaced by the upgrade note.

#### Scenario: Menu order
- **WHEN** a Pro user opens `/settings/favorites`
- **THEN** it shows the page switch, the three layouts and the feed switch, in this order

#### Scenario: Switches are independent
- **WHEN** a Pro user with the page switch off opens the menu
- **THEN** the feed switch can be turned on and saved

#### Scenario: Starter
- **WHEN** a Starter user opens `/settings/favorites`
- **THEN** it shows "The favorites page is part of Pro." with a link to the Plan menu and nothing else

### Requirement: The menu shows each public address with a copy button
Each public address SHALL be shown with a copy button while its switch is saved on, and the page's address SHALL also have an "Open page" link that opens the page in a new tab. The texts SHALL name the page as a web page and the public feed as an RSS feed for feed readers.

#### Scenario: Page address after saving
- **WHEN** the owner turns the page switch on and saves
- **THEN** the menu shows `https://<host>/<id>/favorites` with a copy button and an "Open page" link, without reloading

#### Scenario: Feed address after saving
- **WHEN** the owner turns only the feed switch on and saves
- **THEN** the menu shows `https://<host>/<id>/favorites.xml` with a copy button and shows no page address

#### Scenario: Address hidden while off
- **WHEN** the owner turns a switch off and saves
- **THEN** the address of that switch is no longer shown

#### Scenario: Labels
- **WHEN** a Pro user opens the menu
- **THEN** the page is described as a public web page, and the public feed is described as an RSS feed for feed readers

### Requirement: The page is part of the paid plans
The favorites page and its public feed SHALL be part of the Pro and Publisher plans and of installations without billing, and SHALL NOT be part of Starter. On a plan without it, requests to change the settings SHALL be refused with "The favorites page is part of Pro.", the page and the public feed SHALL answer 404, and the saved settings SHALL be kept and apply again after an upgrade.

#### Scenario: Downgrade
- **WHEN** a Pro user with a public page goes back to Starter
- **THEN** the page returns 404 and the Favorites menu shows the upgrade note

#### Scenario: Back after an upgrade
- **WHEN** the user upgrades to Pro again
- **THEN** the page is public again with the layout they had chosen

#### Scenario: Refused change
- **WHEN** a Starter user sends a request that turns the page on
- **THEN** it is refused with "The favorites page is part of Pro." and nothing changes

### Requirement: The page is published only when the owner turns it on
The page SHALL be off until the owner turns the switch on in the Favorites menu. While off, `/<id>/favorites` SHALL answer 404 and show nothing. Turning it off SHALL take it down at once, and turning it on again SHALL bring it back at the same address.

#### Scenario: Default
- **WHEN** a Pro user never turned the page on and a visitor requests a favorites address
- **THEN** the response is 404 and no page exists

#### Scenario: Turn on
- **WHEN** the owner turns the switch on and a visitor without an account opens the address
- **THEN** the page shows the owner's starred articles

#### Scenario: Turn off
- **WHEN** the owner turns the switch off
- **THEN** the same address answers 404 on the next request

### Requirement: The page has a permanent random address
The page and its public feed SHALL share one ID, at `/<id>/favorites` and `/<id>/favorites.xml`, where `<id>` is 12 random lower-case letters and digits. The ID SHALL be created the first time the page switch or the feed switch is saved on, and SHALL NOT change afterwards. An unknown ID SHALL answer 404, and the numeric account ID SHALL NOT appear in any public address.

#### Scenario: First time on
- **WHEN** the owner turns the page on for the first time
- **THEN** the menu shows `https://<host>/<id>/favorites` with a copy button

#### Scenario: Feed first
- **WHEN** the owner turns only the feed on for the first time and later turns the page on
- **THEN** the page is at `/<id>/favorites` with the same ID as the feed

#### Scenario: Off and on
- **WHEN** the owner turns the page off and on again
- **THEN** the address is the same

#### Scenario: Unknown ID
- **WHEN** a visitor opens `/aaaaaaaaaaaa/favorites` and no page has that ID
- **THEN** the response is 404

### Requirement: The page uses the newsletter public pages' styling
The page SHALL use the newsletter public pages' styling, with the brand header at the top and the brand footer at the bottom. Below the header it SHALL show the heading "Recommended Reads" and the starred articles. The browser title SHALL be "Recommended Reads". In the `Grid` layout the brand header and footer SHALL span the full width of the page, with the logo at the left edge and the controls at the right edge; the other layouts SHALL keep the narrow column.

#### Scenario: Full page
- **WHEN** the owner has set a name, a picture and a LinkedIn profile and the page is public
- **THEN** the page shows the brand header, "Recommended Reads", the picture and name, a LinkedIn icon linking to the profile, the articles and the brand footer

#### Scenario: Title
- **WHEN** a visitor opens the page
- **THEN** the heading and the browser title say "Recommended Reads" and neither says "Favorites"

#### Scenario: Grid chrome
- **WHEN** the page is shown in `Grid`
- **THEN** the logo of the header sits at the left edge of the grid and the header's controls at its right edge, and the footer's content spans the same width

#### Scenario: Narrow layouts keep their chrome
- **WHEN** the same page is shown in `List`
- **THEN** the header and footer stay in the narrow centred column

### Requirement: The page shows the author block
Below the heading the page SHALL show the author block with the picture, the name and a LinkedIn icon link, whichever the owner has set in the Account menu. With no author details set it SHALL show no author block and no name. No other account detail, such as the sign-in name or email, SHALL appear.

#### Scenario: No author details
- **WHEN** the owner has set none of them
- **THEN** the page shows no author block and no name

#### Scenario: Private account name
- **WHEN** the account's sign-in name is `jane@corp.example` and no author name is set
- **THEN** that name appears nowhere on the page

### Requirement: The page lists the starred articles
The page SHALL list the owner's starred articles, most recently starred first. Each article SHALL show its title as a link to the original, the source feed's name and the date it was starred, and the picture and description where the layout shows them. Links SHALL open the original article with `rel="noopener"`. An owner with no starred article SHALL get a short empty-state text.

#### Scenario: Newest first
- **WHEN** the owner starred article A yesterday and article B today
- **THEN** B is listed above A

#### Scenario: Unstarring
- **WHEN** the owner unstars an article
- **THEN** it is gone from the page on the next request

#### Scenario: Nothing starred
- **WHEN** the page is public and the owner has starred nothing
- **THEN** the page shows an empty-state text and no list

### Requirement: The page size depends on the layout
A page SHALL hold 30 articles in `List`, 12 in `Cards`, 12 in `Two-column cards` and 24 in `Grid`.

#### Scenario: Paging
- **WHEN** the owner has 45 starred articles
- **THEN** the first page shows 30 in `List`, 12 in `Cards`, 12 in `Two-column cards` and 24 in `Grid`

### Requirement: The owner chooses the layout
The Favorites menu SHALL offer the layouts `List`, `Cards`, `Two-column cards` and `Grid`, each as an icon with a visible name, chosen like radio buttons, `List` by default. Exactly one SHALL be chosen, the choice SHALL be saved with the other page settings and applied to the page at once, and the arrow keys SHALL move between the options. A layout saved earlier SHALL stay as it was.

#### Scenario: Default
- **WHEN** an owner who never chose a layout opens the Favorites menu
- **THEN** `List` is chosen and the four icons are shown with their names

#### Scenario: Keyboard
- **WHEN** the owner moves between the options with the arrow keys
- **THEN** the focused layout is chosen and announced by its name

#### Scenario: Invalid value
- **WHEN** a request sends a layout other than `list`, `cards`, `two-column` or `grid`
- **THEN** it is refused and the saved layout is unchanged

#### Scenario: Earlier choice
- **WHEN** an owner saved `cards` before the grid existed
- **THEN** the menu still shows `Cards` and the page still shows one column of cards

### Requirement: Each layout arranges the articles differently
`List` SHALL show one line per article, `Cards` one column of cards with pictures, `Two-column cards` cards with pictures in two columns, and `Grid` cards with pictures in a grid that fills the width of the page.

#### Scenario: Choose
- **WHEN** the owner chooses `Two-column cards` and saves
- **THEN** the page shows the articles as cards with pictures, two per row

#### Scenario: Choose grid
- **WHEN** the owner chooses `Grid` and saves
- **THEN** the page shows the articles as cards that fill the full width of the page, in one column on a phone and up to four columns on a wide screen

### Requirement: A card without a picture shows a placeholder
A card without a picture SHALL show a neutral placeholder.

#### Scenario: No picture
- **WHEN** an article has no picture and the page is shown in `Cards`, `Two-column cards` or `Grid`
- **THEN** its card shows a neutral placeholder

### Requirement: The grid layout starts at the left edge
In the `Grid` layout the page content SHALL use the full width of the page with the same side margins as the header, and the heading and the author block (picture, name and icons) SHALL start at the left edge of the grid, not in a narrower centred column. The other layouts SHALL keep their narrow column.

#### Scenario: Grid alignment
- **WHEN** a page with an author picture, a name and icons is shown in `Grid`
- **THEN** the heading, the picture, the name and the icons start at the same left edge as the first card

#### Scenario: Other layouts
- **WHEN** the same page is shown in `List`
- **THEN** the content stays in the narrow centred column

### Requirement: The articles are paged with a page navigator
When the articles take more than one page, the page SHALL show a navigator below them with `Previous` and `Next` links and page numbers: the first and last page, the current page and two pages on each side, with a gap mark between non-adjacent numbers. `Previous` is left out on the first page and `Next` on the last. The navigator SHALL work without script, be left out when there is one page, and a page number beyond the last SHALL answer 404.

#### Scenario: Many pages
- **WHEN** the owner has 400 starred articles in `Grid` (17 pages) and a visitor is on page 8
- **THEN** the navigator shows `Previous`, 1, a gap, 6, 7, 8, 9, 10, a gap, 17 and `Next`

#### Scenario: First page
- **WHEN** a visitor is on page 1 of 3
- **THEN** the navigator shows 1 as the current page, 2, 3 and `Next`, and no `Previous`

#### Scenario: One page
- **WHEN** all articles fit on one page
- **THEN** no navigator is shown

#### Scenario: Beyond the end
- **WHEN** a visitor requests `?page=99` and there are 3 pages
- **THEN** the response is 404

### Requirement: The page navigator marks the current page
The current page SHALL be marked as current for assistive technology and SHALL NOT be a link.

#### Scenario: Keyboard and screen reader
- **WHEN** a visitor reaches the navigator with the keyboard
- **THEN** it is a landmark named "Pages", every number is a focusable link and the current number is announced as the current page

### Requirement: Visitors can view the page in light or dark
The page SHALL offer the same light/dark control as the newsletter public pages, remember the visitor's choice in the browser and apply it before the first paint. Without a choice it SHALL follow the operator's theme setting.

#### Scenario: Switch
- **WHEN** a visitor on the page in the light theme activates the control
- **THEN** the page is dark at once and the control offers the light theme

#### Scenario: Remembered
- **WHEN** the visitor has chosen dark on a newsletter page and opens a favorites page
- **THEN** it is dark from the first paint

### Requirement: The public feed is optional
The Favorites menu SHALL have a switch that publishes the public RSS feed at `/<id>/favorites.xml`, off by default and independent of the page switch. While the feed switch is off the feed SHALL answer 404, and while it is on the feed SHALL be served whether or not the page is public. The feed's channel link SHALL be the page's address while the page is public, and the site's home address otherwise.

#### Scenario: Feed off
- **WHEN** the feed switch is off
- **THEN** the page shows no RSS icon and `/<id>/favorites.xml` answers 404

#### Scenario: Feed without the page
- **WHEN** the feed switch is on and the page switch is off
- **THEN** `/<id>/favorites.xml` serves the starred articles with the site's home address as its channel link, and `/<id>/favorites` answers 404

#### Scenario: Page off keeps the feed
- **WHEN** the page and the feed are on and the owner turns only the page off
- **THEN** `/<id>/favorites` answers 404 and `/<id>/favorites.xml` is still served

### Requirement: The page links the public feed behind an icon
The page SHALL show a Font Awesome RSS icon with an accessible name next to the LinkedIn icon, linking to the feed, only while both the page and the feed are public.

#### Scenario: Feed on
- **WHEN** the owner turns the page and the feed on
- **THEN** the page shows an RSS icon next to the LinkedIn icon, linking to `/<id>/favorites.xml`

#### Scenario: No LinkedIn profile
- **WHEN** the feed is published and the owner has set no LinkedIn profile
- **THEN** the RSS icon is shown on its own

### Requirement: Public pages follow the account's availability
The page and the public feed SHALL answer 404 for a suspended account and after the account is deleted, and the page SHALL be checked on every request so that turning it off or unstarring is never served from a cache. The settings and the page's address SHALL be part of the account export, and deleting the account SHALL delete them.

#### Scenario: Suspended
- **WHEN** an account with a public page is suspended
- **THEN** the page and the feed answer 404

#### Scenario: Export
- **WHEN** an owner downloads their data
- **THEN** it lists whether the page and the feed are public, the layout and the page's ID

#### Scenario: Deleted account
- **WHEN** the owner deletes their account
- **THEN** the page and the feed answer 404 and the stored settings are gone

### Requirement: The update publishes nothing that was hidden
When the update that separates the two switches is installed, every account whose feed switch is on while its page switch is off SHALL have its feed switch turned off. Accounts with both switches on, or the feed switch off, SHALL keep their values.

#### Scenario: Hidden feed stays hidden
- **WHEN** an account had the page off and the feed switch on before the update
- **THEN** after the update its feed switch is off and `/<id>/favorites.xml` answers 404

#### Scenario: Public feed stays public
- **WHEN** an account had the page and the feed on before the update
- **THEN** both are still public after the update
