## ADDED Requirements

### Requirement: In the grid layout the header and footer span the page
When the page is shown in the `Grid` layout, the brand header and the brand footer SHALL span the full page width with the same side padding as the grid, so their left and right edges line up with the grid: the logo at the left edge and the header's other controls at the right edge. In every other layout the header and footer SHALL keep their normal width. Other public pages SHALL be unchanged.

#### Scenario: Grid on a wide screen
- **WHEN** a visitor opens a page whose layout is `Grid` on a 1920 px wide screen
- **THEN** the header logo and the first card share the same left edge, the header's right-hand controls and the last card in a row share the same right edge, and the footer starts at that left edge

#### Scenario: Other layouts
- **WHEN** a visitor opens a page whose layout is `List`, `Cards` or `Two-column cards`
- **THEN** the header and footer keep their normal width

#### Scenario: Newsletter pages
- **WHEN** a visitor opens the newsletter overview or an edition
- **THEN** the header and footer keep their normal width

### Requirement: The layout choice stays on one line and wraps on narrow screens
The layout choice in the Favorites menu SHALL show all its options in one row whenever the width allows it. Each option SHALL keep a fixed size; when the row is too narrow, options SHALL continue on the next line instead of becoming smaller.

#### Scenario: Four options on a wide screen
- **WHEN** a Pro user opens the Favorites menu on a screen wide enough for four options
- **THEN** `List`, `Cards`, `Two-column cards` and `Grid` are on one line

#### Scenario: Narrow screen
- **WHEN** the menu is opened on a screen too narrow for four options
- **THEN** the options that don't fit continue on the next line at the same size as before
