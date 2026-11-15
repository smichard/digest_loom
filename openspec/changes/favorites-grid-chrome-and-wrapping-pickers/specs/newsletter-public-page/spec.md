## ADDED Requirements

### Requirement: The author block's icons sit close together
In the author block the RSS icon SHALL sit closer to the LinkedIn icon than before: the visible space between the two icons SHALL be about half of what it was. Both icons SHALL stay centred on the name's line and keep a tap target of at least 44 px.

#### Scenario: Both icons
- **WHEN** a page shows an author with a LinkedIn profile and a public feed
- **THEN** the RSS icon is directly after the LinkedIn icon with about half the previous visible gap, and both are vertically centred on the name

#### Scenario: Only one icon
- **WHEN** a page shows only one of the two icons
- **THEN** its position next to the name is unchanged
