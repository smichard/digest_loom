# newsletter-public-page Specification

## Purpose

Lets a newsletter owner present the newsletter on its public page with a header image and a short description, and makes the page shareable, searchable and restylable by the operator.

## Requirements

### Requirement: The owner writes a short description
The Newsletter settings menu SHALL have a multi-line description field, which is the newsletter's introduction, with a live character count against its limit of 1000 characters. It SHALL be plain text with its line breaks kept. A new save over the limit SHALL be refused with a message naming the limit. A longer text saved before this limit SHALL be kept and shown until it is edited. An empty description SHALL be left out of the page.

#### Scenario: Counter
- **WHEN** the owner has typed 120 characters
- **THEN** the field shows `120 / 1000`

#### Scenario: Between the old and the new limit
- **WHEN** the owner saves a description of 281 to 1000 characters
- **THEN** it is saved and the public page shows it

#### Scenario: Too long
- **WHEN** the owner saves a description of 1001 characters
- **THEN** it is refused with "The description can have at most 1000 characters." and nothing changes

#### Scenario: Earlier long text
- **WHEN** a description of 1500 characters was saved before and the owner saves another setting without editing it
- **THEN** the description is unchanged and the public page shows it

#### Scenario: Empty
- **WHEN** the description is empty
- **THEN** the public page shows no description block

### Requirement: The owner uploads a header image
The Newsletter settings menu SHALL let the owner upload a header image in JPEG, PNG or WebP of at most 2 MB, showing the recommended size 1200×400 pixels, a preview, and `Replace` and `Remove` actions. Other types, larger files, files whose content is not the declared image type and images below 400 pixels wide SHALL be refused with a message. Only the newsletter's owner SHALL be able to change it.

#### Scenario: Upload
- **WHEN** the owner uploads a 1200×400 JPEG of 300 KB
- **THEN** the menu shows its preview and the public page shows it as the header

#### Scenario: Wrong type
- **WHEN** the owner uploads a GIF or a text file named `x.jpg`
- **THEN** it is refused and the current image, if any, stays

#### Scenario: Too large
- **WHEN** the owner uploads a 3 MB PNG
- **THEN** it is refused with a message naming the 2 MB limit

#### Scenario: Replace and remove
- **WHEN** the owner replaces the image and later removes it
- **THEN** the old files are deleted, and the public page shows the fallback banner

#### Scenario: Other user
- **WHEN** user B sends a request to change user A's header image
- **THEN** the response is 404 and nothing changes

### Requirement: Header images are stored without metadata in three sizes
An uploaded header image SHALL be re-encoded without EXIF or other metadata and stored with the other public images at widths of 400, 800 and 1200 pixels, never enlarged. The public page SHALL offer them as a responsive set, load the image lazily, and use the newsletter name as its alternative text.

#### Scenario: Sizes
- **WHEN** a 2400×800 image is uploaded
- **THEN** versions 400, 800 and 1200 pixels wide are stored and the page offers all three

#### Scenario: Metadata
- **WHEN** a JPEG with GPS EXIF data is uploaded
- **THEN** none of the stored files contains EXIF data

#### Scenario: Small image
- **WHEN** a 900-pixel-wide image is uploaded
- **THEN** versions of 400 and 800 pixels are stored, and the original width stands in for the largest

### Requirement: Without an image the page has a banner
While no header image is set, the overview page SHALL show the brand header instead of a coloured banner; the newsletter name stays as the page's heading below it. A set header image SHALL be shown at the top as before, without the brand header.

#### Scenario: No image
- **WHEN** a newsletter without a header image is opened
- **THEN** the top shows the logo at the left and `Get started` at the right, no coloured banner and no broken image, and the newsletter name is the heading

#### Scenario: With an image
- **WHEN** a newsletter with a header image is opened
- **THEN** the image is at the top, as before

### Requirement: The owner sees and copies the public address
While the public page is on, the menu SHALL show its address with a `Copy` button that copies it to the clipboard and confirms it.

#### Scenario: Copy
- **WHEN** the owner presses `Copy`
- **THEN** the full address is on the clipboard and the button says it was copied

### Requirement: The newsletter page links to the public page
While the public page is on, the newsletter page SHALL show a link labelled `View Newsletter Online` above the list of past editions. It SHALL open the public page in a new tab and SHALL NOT print the address. While the public page is off, the link SHALL NOT be shown.

#### Scenario: Public page on
- **WHEN** the owner opens the newsletter page while the public page is on
- **THEN** `View Newsletter Online` is shown above `Past editions` and opens the public page in a new tab

#### Scenario: Public page off
- **WHEN** the owner opens the newsletter page while the public page is off
- **THEN** no `View Newsletter Online` link is shown

### Requirement: Public pages carry search and sharing metadata
The overview page SHALL have the newsletter name as its title, the description (cut to 160 characters) as its meta description, its canonical address, and Open Graph and Twitter card tags with the header image, when set, as the image. An edition page SHALL have the edition's subject and an excerpt of its text as title and description, its canonical address, and the newsletter's header image as the fallback image. Metadata SHALL be escaped.

#### Scenario: Overview tags
- **WHEN** a search engine fetches the overview page of "Running On Clouds" with a header image
- **THEN** the title is "Running On Clouds", `og:image` is the 1200-pixel image, and the canonical link is the page's address

#### Scenario: Edition tags
- **WHEN** a social network fetches edition 3
- **THEN** `og:title` is the edition's subject and `og:description` starts with its text

#### Scenario: Markup in the name
- **WHEN** the newsletter is named `A "quoted" <b>name</b>`
- **THEN** the tags contain the name escaped and no markup is injected

### Requirement: Public pages use the application's styling
Overview and edition pages SHALL load the application's stylesheet including the custom stylesheet, so an operator's overrides restyle them, and SHALL run without scripts. They SHALL be usable on a phone and with the keyboard, with labelled form fields, visible focus and sufficient contrast.

#### Scenario: Custom styles
- **WHEN** the custom stylesheet sets another accent colour
- **THEN** the public pages use it

#### Scenario: Keyboard
- **WHEN** a visitor tabs through the overview page
- **THEN** focus reaches the email field, the button and each edition link in order, each with a visible focus outline

#### Scenario: No scripts
- **WHEN** a visitor opens the overview page with scripts blocked
- **THEN** the page and the sign-up form work

### Requirement: The header image and description leave with the account
The account export SHALL include the description and the header image's address. Deleting an account SHALL delete the stored header image files.

#### Scenario: Deletion
- **WHEN** a user with a header image deletes their account
- **THEN** all three stored image files are gone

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
