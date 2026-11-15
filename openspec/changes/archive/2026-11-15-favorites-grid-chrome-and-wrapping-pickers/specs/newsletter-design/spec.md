## MODIFIED Requirements

### Requirement: Three predefined templates
The Newsletter settings menu SHALL offer exactly three templates, each shown as a small icon with a visible name and chosen like radio buttons: `List` (links as a list), `Cards` (links as one column of cards with pictures) and `Two-column cards` (links as cards with pictures in two columns). Exactly one SHALL be chosen. `List` SHALL be used until the owner chooses another. Choosing a template SHALL change only how links are shown. The options SHALL keep their size and sit on one line, and SHALL wrap onto further lines on a narrow screen instead of shrinking.

#### Scenario: Default
- **WHEN** a newsletter owner who never chose a template opens the design editor
- **THEN** `List` is chosen and the three icons are shown with their names

#### Scenario: Choose
- **WHEN** the owner chooses `Two-column cards` and previews an edition with four links that have pictures
- **THEN** the preview shows the links as cards with pictures, two per row

#### Scenario: Odd number of links
- **WHEN** an edition with three links is rendered with `Two-column cards`
- **THEN** the third card sits alone in the left half of the last row

#### Scenario: Keyboard
- **WHEN** the owner moves between the three templates with the arrow keys
- **THEN** the focused template is chosen and announced by its name

#### Scenario: One line
- **WHEN** the owner opens the design editor on a wide screen
- **THEN** the three options sit on one line at their full size

#### Scenario: Narrow screen
- **WHEN** the owner opens the design editor on a 360 pixel wide screen
- **THEN** the options wrap onto further lines at the same size instead of shrinking
