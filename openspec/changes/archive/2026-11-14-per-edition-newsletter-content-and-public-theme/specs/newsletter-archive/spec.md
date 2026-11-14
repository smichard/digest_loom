## ADDED Requirements

### Requirement: The author's LinkedIn link is an icon
On the overview page, the author's LinkedIn link SHALL be shown as the Font Awesome LinkedIn brand icon instead of the word `LinkedIn`, linking to the same address in a new tab, keyboard-focusable with a visible focus outline and named `LinkedIn` for assistive technology, announced once. The icon SHALL follow the page's text colour in both themes. Without a LinkedIn address nothing SHALL be shown.

#### Scenario: Icon shown
- **WHEN** the author has a LinkedIn address and a visitor opens the overview page
- **THEN** the author block shows the LinkedIn icon and the text `LinkedIn` is not visible

#### Scenario: Same target
- **WHEN** a visitor activates the icon
- **THEN** the author's LinkedIn address opens in a new tab

#### Scenario: Accessible name
- **WHEN** a screen reader reaches the icon link
- **THEN** it announces a link named `LinkedIn`, once

#### Scenario: Both themes
- **WHEN** a visitor switches between light and dark
- **THEN** the icon stays visible against the background in both

#### Scenario: No address
- **WHEN** the author has no LinkedIn address
- **THEN** no icon and no link are shown
