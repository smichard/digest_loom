## ADDED Requirements

### Requirement: A past edition links back to the newsletter page
The page of a past edition SHALL show, at the top of its left pane, a link to the newsletter page that is styled like the main navigation's `Newsletter` item: the envelope icon at the left of the label `Newsletter`, with the same size, padding, shape, hover and focus styles. It SHALL NOT be preceded by `«`. It SHALL be reachable by keyboard with a visible focus outline and SHALL be at least as tall as the navigation items.

#### Scenario: Back link
- **WHEN** a user opens edition 2 from the list of past editions
- **THEN** the top of the left pane shows an envelope and `Newsletter` styled like the navigation item, without `«`

#### Scenario: Follow the link
- **WHEN** the user clicks it
- **THEN** the newsletter page opens, as before

#### Scenario: Keyboard
- **WHEN** the user tabs to the link
- **THEN** it shows the visible focus outline of the navigation items, and Enter opens the newsletter page
