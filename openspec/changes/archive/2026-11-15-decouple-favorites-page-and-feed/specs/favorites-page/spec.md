# Spec Delta

## MODIFIED Requirements

### Requirement: The Favorites menu holds the page settings
The settings page SHALL have a `Favorites` menu, after `Newsletter`, for every account. It SHALL contain, top to bottom: the switch that publishes the page with the page's address, the layout choice, the switch that publishes the RSS feed with the feed's address, and the personal feed URL with a copy button and a "Regenerate feed URL" button. The two switches SHALL be usable independently of each other. Each public address SHALL be shown with a copy button while its switch is saved on, and the page's address SHALL also have an "Open page" link that opens the page in a new tab. The texts SHALL name the page as a web page and both feeds as RSS feeds for feed readers. On a plan without the page the switches and the layout choice SHALL be replaced by the upgrade note, and the personal feed URL SHALL stay.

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

### Requirement: The public feed is optional and linked behind an icon
The Favorites menu SHALL have a switch that publishes the public RSS feed at `/<id>/favorites.xml`, off by default and independent of the page switch. While the feed switch is off the feed SHALL answer 404, and while it is on the feed SHALL be served whether or not the page is public. The page SHALL show a Font Awesome RSS icon with an accessible name next to the LinkedIn icon, linking to the feed, only while both the page and the feed are public. The feed's channel link SHALL be the page's address while the page is public, and the site's home address otherwise.

#### Scenario: Feed on
- **WHEN** the owner turns the page and the feed on
- **THEN** the page shows an RSS icon next to the LinkedIn icon, linking to `/<id>/favorites.xml`

#### Scenario: Feed off
- **WHEN** the feed switch is off
- **THEN** the page shows no RSS icon and `/<id>/favorites.xml` answers 404

#### Scenario: Feed without the page
- **WHEN** the feed switch is on and the page switch is off
- **THEN** `/<id>/favorites.xml` serves the starred articles with the site's home address as its channel link, and `/<id>/favorites` answers 404

#### Scenario: Page off keeps the feed
- **WHEN** the page and the feed are on and the owner turns only the page off
- **THEN** `/<id>/favorites` answers 404 and `/<id>/favorites.xml` is still served

#### Scenario: No LinkedIn profile
- **WHEN** the feed is published and the owner has set no LinkedIn profile
- **THEN** the RSS icon is shown on its own

## REMOVED Requirements

### Requirement: Turning the page off takes the feed down
**Reason**: The page and the feed are now published independently, so an owner can offer a feed without a public page.
**Migration**: On the update, a saved feed switch that is on while the page switch is off SHALL be turned off, so nothing that was hidden becomes public. After that an owner who wants neither public turns off both switches.

## ADDED Requirements

### Requirement: The update publishes nothing that was hidden
When the update that separates the two switches is installed, every account whose feed switch is on while its page switch is off SHALL have its feed switch turned off. Accounts with both switches on, or the feed switch off, SHALL keep their values.

#### Scenario: Hidden feed stays hidden
- **WHEN** an account had the page off and the feed switch on before the update
- **THEN** after the update its feed switch is off and `/<id>/favorites.xml` answers 404

#### Scenario: Public feed stays public
- **WHEN** an account had the page and the feed on before the update
- **THEN** both are still public after the update
