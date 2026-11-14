# favorites-page Specification

## Purpose
Lets an account owner publish their starred articles on a public page that looks like the newsletter overview page, with the layout and an optional public RSS feed chosen in a settings menu.

## Requirements

### Requirement: The Favorites menu holds the page settings
The settings page SHALL have a `Favorites` menu, after `Newsletter`, for every account. It SHALL contain, top to bottom: the switch that publishes the page, the layout choice, the switch that publishes the RSS feed, and the personal feed URL with a copy button and a "Regenerate feed URL" button. On a plan without the page the switches and the layout choice SHALL be replaced by the upgrade note, and the personal feed URL SHALL stay.

#### Scenario: Menu order
- **WHEN** a Pro user opens `/settings/favorites`
- **THEN** it shows the page switch, the three layouts, the feed switch and the personal feed URL, in this order

#### Scenario: Starter
- **WHEN** a Starter user opens `/settings/favorites`
- **THEN** it shows "The favorites page is part of Pro." with a link to the Plan menu, and the personal feed URL with its buttons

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
The page SHALL be found at `/<id>/favorites`, where `<id>` is 12 random lower-case letters and digits created when the page is first turned on, and SHALL NOT change afterwards. The Favorites menu SHALL show the address with a copy button once it exists. An unknown ID SHALL answer 404, and the numeric account ID SHALL NOT appear in any public address.

#### Scenario: First time on
- **WHEN** the owner turns the page on for the first time
- **THEN** the menu shows `https://<host>/<id>/favorites` with a copy button

#### Scenario: Off and on
- **WHEN** the owner turns the page off and on again
- **THEN** the address is the same

#### Scenario: Unknown ID
- **WHEN** a visitor opens `/aaaaaaaaaaaa/favorites` and no page has that ID
- **THEN** the response is 404

### Requirement: The page looks like the newsletter overview
The page SHALL use the newsletter public pages' styling, with the brand header at the top and the brand footer at the bottom. Below the header it SHALL show the heading "Favorites", the author block with the picture, the name and a LinkedIn icon link, whichever the owner has set in the Account menu, and the starred articles. With no author details set it SHALL show no author block and no name. No other account detail, such as the sign-in name or email, SHALL appear.

#### Scenario: Full page
- **WHEN** the owner has set a name, a picture and a LinkedIn profile and the page is public
- **THEN** the page shows the brand header, "Favorites", the picture and name, a LinkedIn icon linking to the profile, the articles and the brand footer

#### Scenario: No author details
- **WHEN** the owner has set none of them
- **THEN** the page shows no author block and no name

#### Scenario: Private account name
- **WHEN** the account's sign-in name is `jane@corp.example` and no author name is set
- **THEN** that name appears nowhere on the page

### Requirement: The page lists the starred articles
The page SHALL list the owner's starred articles, most recently starred first, 30 per page with `Older` and `Newer` links. Each article SHALL show its title as a link to the original, the source feed's name and the date it was starred, and the picture and description where the layout shows them. Links SHALL open the original article with `rel="noopener"`. An owner with no starred article SHALL get a short empty-state text.

#### Scenario: Newest first
- **WHEN** the owner starred article A yesterday and article B today
- **THEN** B is listed above A

#### Scenario: Paging
- **WHEN** the owner has 45 starred articles
- **THEN** the first page shows 30 and an `Older` link, and the second shows 15 and a `Newer` link

#### Scenario: Unstarring
- **WHEN** the owner unstars an article
- **THEN** it is gone from the page on the next request

#### Scenario: Nothing starred
- **WHEN** the page is public and the owner has starred nothing
- **THEN** the page shows an empty-state text and no list

### Requirement: The owner chooses the layout
The Favorites menu SHALL offer the layouts `List` (one line per article), `Cards` (one column of cards with pictures) and `Two-column cards` (cards with pictures in two columns), each as an icon with a visible name, chosen like radio buttons, `List` by default. Exactly one SHALL be chosen, the choice SHALL be saved with the other page settings and applied to the page at once, and the arrow keys SHALL move between the options. A card without a picture SHALL show a neutral placeholder.

#### Scenario: Default
- **WHEN** an owner who never chose a layout opens the Favorites menu
- **THEN** `List` is chosen and the three icons are shown with their names

#### Scenario: Choose
- **WHEN** the owner chooses `Two-column cards` and saves
- **THEN** the page shows the articles as cards with pictures, two per row

#### Scenario: Keyboard
- **WHEN** the owner moves between the options with the arrow keys
- **THEN** the focused layout is chosen and announced by its name

#### Scenario: Invalid value
- **WHEN** a request sends a layout other than `list`, `cards` or `two-column`
- **THEN** it is refused and the saved layout is unchanged

### Requirement: Visitors can view the page in light or dark
The page SHALL offer the same light/dark control as the newsletter public pages, remember the visitor's choice in the browser and apply it before the first paint. Without a choice it SHALL follow the operator's theme setting.

#### Scenario: Switch
- **WHEN** a visitor on the page in the light theme activates the control
- **THEN** the page is dark at once and the control offers the light theme

#### Scenario: Remembered
- **WHEN** the visitor has chosen dark on a newsletter page and opens a favorites page
- **THEN** it is dark from the first paint

### Requirement: The public feed is optional and linked behind an icon
The Favorites menu SHALL have a switch that publishes the public RSS feed, off by default and available only while the page is on. While the feed is published, the page SHALL show a Font Awesome RSS icon with an accessible name next to the LinkedIn icon, linking to the public feed. Otherwise the page SHALL show no feed icon or link.

#### Scenario: Feed on
- **WHEN** the owner turns the page and the feed on
- **THEN** the page shows an RSS icon next to the LinkedIn icon, linking to `/<id>/favorites.xml`

#### Scenario: Feed off
- **WHEN** the feed switch is off
- **THEN** the page shows no RSS icon and `/<id>/favorites.xml` answers 404

#### Scenario: No LinkedIn profile
- **WHEN** the feed is published and the owner has set no LinkedIn profile
- **THEN** the RSS icon is shown on its own

### Requirement: Turning the page off takes the feed down
While the page is off, the public feed SHALL answer 404 whatever the feed switch says, and the feed switch SHALL keep its value for when the page is turned on again.

#### Scenario: Page off
- **WHEN** the feed switch is on and the owner turns the page off
- **THEN** both `/<id>/favorites` and `/<id>/favorites.xml` answer 404

#### Scenario: Page on again
- **WHEN** the owner turns the page on again
- **THEN** the feed is published again without touching its switch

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
