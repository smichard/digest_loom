# Spec Delta

## ADDED Requirements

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
