## ADDED Requirements

### Requirement: Public pages carry the brand header
While the overview page has no header image, and on every edition page, the top of the page SHALL be the brand header: the Digest Loom logo at the left and a `Get started` link to `https://digestloom.app` at the right. The logo variant SHALL follow the theme. The link SHALL be reachable by keyboard with a visible focus outline.

#### Scenario: Edition page
- **WHEN** a visitor opens an edition page
- **THEN** the logo is at the top left and `Get started` at the top right, linking to `https://digestloom.app`

#### Scenario: Dark theme
- **WHEN** the theme is dark
- **THEN** the header shows the dark-surface logo variant

### Requirement: Public pages end with a page footer
Overview and edition pages SHALL end with a footer in the page's own style, not the mail footer's: the logo, the tagline "Curate what matters.", a rule and the line "© <current year> Digest Loom. All rights reserved." It SHALL not contain a postal address.

#### Scenario: Footer
- **WHEN** a visitor scrolls to the end of the overview page or an edition page
- **THEN** the footer shows the logo, the tagline and the copyright line

## MODIFIED Requirements

### Requirement: Without an image the page has a banner
While no header image is set, the overview page SHALL show the brand header instead of a coloured banner; the newsletter name stays as the page's heading below it. A set header image SHALL be shown at the top as before, without the brand header.

#### Scenario: No image
- **WHEN** a newsletter without a header image is opened
- **THEN** the top shows the logo at the left and `Get started` at the right, no coloured banner and no broken image, and the newsletter name is the heading

#### Scenario: With an image
- **WHEN** a newsletter with a header image is opened
- **THEN** the image is at the top, as before
