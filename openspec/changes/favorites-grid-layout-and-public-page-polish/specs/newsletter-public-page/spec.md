## ADDED Requirements

### Requirement: Public pages show the brand icon and aligned author icons
Every public page, which is the newsletter overview, each edition, the sign-up page and the favorites page, SHALL declare the Digest Loom favicon set that the app uses, with addresses that resolve from any public path. In the author block of the overview and of the favorites page, the LinkedIn and RSS icons SHALL be centred on the line of the author's name, and SHALL keep a touch target of at least 44 by 44 pixels.

#### Scenario: Favicon on the overview
- **WHEN** a visitor opens a newsletter overview
- **THEN** the page declares the SVG and ICO favicons, the touch icon and the manifest, all as absolute paths on the site

#### Scenario: Favicon on the favorites page
- **WHEN** a visitor opens `/<id>/favorites`
- **THEN** it declares the same icons as the overview

#### Scenario: Icons beside a name
- **WHEN** the author block shows a name, a LinkedIn icon and an RSS icon
- **THEN** the centres of both icons are on the same horizontal line as the centre of the name

#### Scenario: Narrow screen
- **WHEN** the name and icons don't fit on one line
- **THEN** the icons wrap as a group, each still at least 44 by 44 pixels
