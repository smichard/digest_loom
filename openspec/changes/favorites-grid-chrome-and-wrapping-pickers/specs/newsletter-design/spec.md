## ADDED Requirements

### Requirement: The template choice wraps on narrow screens
The template choice in the Newsletter design menu SHALL show its options in one row whenever the width allows it. Each option SHALL keep a fixed size; when the row is too narrow, options SHALL continue on the next line instead of becoming smaller.

#### Scenario: Wide screen
- **WHEN** the owner opens the design editor on a screen wide enough for three options
- **THEN** all three templates are on one line

#### Scenario: Narrow screen
- **WHEN** the screen is too narrow for three options
- **THEN** the options that don't fit continue on the next line at the same size as before
