## MODIFIED Requirements

### Requirement: General settings offer theme, dark background and auto-advance
The General menu SHALL offer these settings, each showing its current effective value:
- The theme, as a choice of `System`, `Light` and `Dark`. Each option's label SHALL be centred, horizontally and vertically, inside its box at every screen width.
- The dark background colour, as a colour picker plus an option to use the default.
- Auto-advance on or off.
- The auto-advance interval, as a choice of 10 s, 15 s, 30 s, 45 s, 1 min and 2 min, with 30 s as the default.

#### Scenario: Current values shown
- **WHEN** `APP_THEME=dark` is set, nothing is saved, and a reader opens the General menu
- **THEN** the theme choice shows `Dark`, auto-advance shows off and the interval shows 30 s

#### Scenario: Interval choices
- **WHEN** a reader opens the interval choice
- **THEN** exactly the options 10 s, 15 s, 30 s, 45 s, 1 min and 2 min are offered

#### Scenario: Theme labels centred on a phone
- **WHEN** a reader opens the General menu at phone width
- **THEN** the labels `System`, `Light` and `Dark` are each centred inside their box
