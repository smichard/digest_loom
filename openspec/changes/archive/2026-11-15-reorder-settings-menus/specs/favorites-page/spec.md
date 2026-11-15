## MODIFIED Requirements

### Requirement: The Favorites menu holds the page settings
The settings page SHALL have a `Favorites` menu, directly below `Feeds`, for every account. It SHALL contain, top to bottom: the switch that publishes the page with the page's address, the layout choice, the switch that publishes the RSS feed with the feed's address, and the personal feed URL with a copy button and a "Regenerate feed URL" button. The two switches SHALL be usable independently of each other. Each public address SHALL be shown with a copy button while its switch is saved on, and the page's address SHALL also have an "Open page" link that opens the page in a new tab. The texts SHALL name the page as a web page and both feeds as RSS feeds for feed readers. On a plan without the page the switches and the layout choice SHALL be replaced by the upgrade note, and the personal feed URL SHALL stay.

#### Scenario: Menu order
- **WHEN** a Pro user opens `/settings/favorites`
- **THEN** it shows the page switch, the three layouts, the feed switch and the personal feed URL, in this order

#### Scenario: Switches are independent
- **WHEN** a Pro user with the page switch off opens the menu
- **THEN** the feed switch can be turned on and saved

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
- **THEN** the page is described as a public web page, and the public and personal feeds are described as RSS feeds for feed readers

#### Scenario: Starter
- **WHEN** a Starter user opens `/settings/favorites`
- **THEN** it shows "The favorites page is part of Pro." with a link to the Plan menu, and the personal feed URL with its buttons
