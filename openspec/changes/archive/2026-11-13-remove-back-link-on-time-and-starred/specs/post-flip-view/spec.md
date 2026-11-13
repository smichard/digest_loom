## MODIFIED Requirements

### Requirement: Back keeps the drawer open
Activating the "« Back" link in the drawer SHALL show the home page in flip view with the drawer still open, so the user can pick another filter. Activating a tag or feed in the drawer SHALL show the filtered page with the drawer closed. The link SHALL be shown only on a search result, a tag page, a feed page or a page after the first; it SHALL NOT be shown for the time filter alone or on the starred view.

#### Scenario: Back from a filter
- **WHEN** the user is on a tag page in flip view, opens the drawer and activates "« Back"
- **THEN** the home page is shown in flip view with the drawer open

#### Scenario: Filter closes the drawer
- **WHEN** the user opens the drawer on the home page and activates a tag
- **THEN** the tag's page is shown in flip view with the drawer closed

#### Scenario: Time filter alone
- **WHEN** the user opens the drawer on `/?since=24h`
- **THEN** no "« Back" link is shown

### Requirement: Back link label
The sidebar link that returns to the home page SHALL be labelled "« Back" in every view. It SHALL be shown only on a search result, a tag page, a feed page or a page after the first. Choosing a time filter or opening the starred view SHALL NOT add it.

#### Scenario: Label in list view
- **WHEN** the user opens a tag page in list view
- **THEN** the sidebar shows a "« Back" link to the home page

#### Scenario: Label in flip drawer
- **WHEN** the user opens the drawer on a tag page in flip view
- **THEN** the drawer shows a "« Back" link to the home page

#### Scenario: Choose a time filter
- **WHEN** a reader on the home page chooses `24 h`
- **THEN** the page reloads as `/?since=24h` and no "« Back" link appears

#### Scenario: Open the starred view
- **WHEN** a reader opens the Starred list
- **THEN** no "« Back" link appears

#### Scenario: Time filter on a tag page
- **WHEN** a reader on `/t/Ecosystem` chooses `7 days`
- **THEN** the "« Back" link is still shown
