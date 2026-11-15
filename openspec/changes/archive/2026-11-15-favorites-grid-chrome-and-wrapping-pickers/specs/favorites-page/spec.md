## MODIFIED Requirements

### Requirement: The page uses the newsletter public pages' styling
The page SHALL use the newsletter public pages' styling, with the brand header at the top and the brand footer at the bottom. Below the header it SHALL show the heading "Recommended Reads" and the starred articles. The browser title SHALL be "Recommended Reads". In the `Grid` layout the brand header and footer SHALL span the full width of the page, with the logo at the left edge and the controls at the right edge; the other layouts SHALL keep the narrow column.

#### Scenario: Full page
- **WHEN** the owner has set a name, a picture and a LinkedIn profile and the page is public
- **THEN** the page shows the brand header, "Recommended Reads", the picture and name, a LinkedIn icon linking to the profile, the articles and the brand footer

#### Scenario: Title
- **WHEN** a visitor opens the page
- **THEN** the heading and the browser title say "Recommended Reads" and neither says "Favorites"

#### Scenario: Grid chrome
- **WHEN** the page is shown in `Grid`
- **THEN** the logo of the header sits at the left edge of the grid and the header's controls at its right edge, and the footer's content spans the same width

#### Scenario: Narrow layouts keep their chrome
- **WHEN** the same page is shown in `List`
- **THEN** the header and footer stay in the narrow centred column
