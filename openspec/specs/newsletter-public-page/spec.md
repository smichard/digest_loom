# newsletter-public-page Specification

## Purpose

Lets a newsletter owner present the newsletter on its public page with a header image and a short description, and makes the page shareable, searchable and restylable by the operator.

## Requirements

### Requirement: The owner writes a short description
The Newsletter settings menu SHALL have a multi-line description field, which is the newsletter's introduction, with a live character count against its limit of 1000 characters. It SHALL accept the Markdown subset of `markdown-text`. A new save over the limit SHALL be refused with a message naming the limit. A longer text saved before this limit SHALL be kept and shown until it is edited. An empty description SHALL be left out of the page.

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

### Requirement: The description is rendered as Markdown
The public page SHALL render the description in the web context, and its meta description SHALL be the text without the Markdown syntax.

#### Scenario: Markdown
- **WHEN** the description is `Notes on **the cloud**`
- **THEN** the public page shows "the cloud" in bold, and the page's meta description says "Notes on the cloud"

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
Overview, edition and sign-up pages SHALL load the application's stylesheet including the custom stylesheet, so an operator's overrides restyle them. Reading, subscribing and every link SHALL work with scripts blocked; the only script is the theme switch's, loaded from the site itself. They SHALL be usable on a phone and with the keyboard, with labelled form fields, visible focus and sufficient contrast.

#### Scenario: Custom styles
- **WHEN** the custom stylesheet sets another accent colour
- **THEN** the public pages use it

#### Scenario: Keyboard
- **WHEN** a visitor tabs through the overview page
- **THEN** focus reaches the theme switch, the email field, the button and each edition link in order, each with a visible focus outline

#### Scenario: No scripts
- **WHEN** a visitor opens the overview page with scripts blocked
- **THEN** the page and the sign-up form work, the theme switch is not shown, and the operator's theme applies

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

### Requirement: The author icons sit close together
When both icons are shown, the RSS icon SHALL sit closer to the LinkedIn icon, at about half the gap the two touch targets would otherwise leave.

#### Scenario: Icons close together
- **WHEN** the author block shows both the LinkedIn and the RSS icon
- **THEN** the visible gap between the two marks is about half of what the two touch targets leave, and each icon is still separately clickable

#### Scenario: RSS icon alone
- **WHEN** the author block shows the RSS icon without a LinkedIn profile
- **THEN** the icon keeps its place and is not pulled towards the name

### Requirement: The owner gives their name
The Account menu SHALL have an optional text field "Your name" for accounts that have newsletters, directly below the email, of at most 60 characters. A longer name SHALL be refused with a message naming the limit. An empty field SHALL clear the name. The Newsletter settings menu SHALL NOT have this field.

#### Scenario: Position
- **WHEN** the owner opens the Account menu
- **THEN** below the email are, in this order, the name field, the profile picture and the LinkedIn profile field, followed by the time zone

#### Scenario: Save and clear
- **WHEN** the owner saves "Jane Doe" and later saves an empty name
- **THEN** the name is shown after the first save and gone after the second

#### Scenario: Too long
- **WHEN** the owner saves a name of 61 characters
- **THEN** it is refused with "The name can have at most 60 characters." and nothing changes

#### Scenario: Gone from the Newsletter menu
- **WHEN** the owner opens the Newsletter settings menu
- **THEN** it shows no name, profile picture or LinkedIn field

### Requirement: The owner uploads a profile picture
Below the name field, the Account menu SHALL let the owner upload a profile picture in JPEG, PNG or WebP of at most 2 MB, with a preview and `Replace` and `Remove` actions. The picture SHALL be shown cropped to a square and stored without its photo metadata. Only the account's owner SHALL be able to change it. It SHALL NOT need a saved newsletter title.

#### Scenario: Upload
- **WHEN** the owner uploads a 600×800 JPEG of 300 KB
- **THEN** the menu shows a square preview and the public page shows the picture

#### Scenario: Remove
- **WHEN** the owner presses `Remove`
- **THEN** the picture and its files are gone and the public page shows no picture

#### Scenario: Before a title
- **WHEN** the owner has not saved a newsletter title yet and uploads a picture in the Account menu
- **THEN** the picture is saved and appears on the public page once the newsletter has one

### Requirement: A profile picture must be a large enough image
The picture SHALL be at least 200 pixels wide and high. Other types, larger files, files whose content is not the declared image type and smaller images SHALL be refused with a message.

#### Scenario: Wrong type
- **WHEN** the owner uploads a GIF or a text file named `x.jpg`
- **THEN** it is refused with a message and the earlier picture stays

#### Scenario: Too small
- **WHEN** the owner uploads a 150×150 PNG
- **THEN** it is refused with "The picture must be at least 200 pixels wide and high." and nothing changes

### Requirement: The owner gives a LinkedIn profile
Below the profile picture, the Account menu SHALL have an optional field for a LinkedIn profile address. Only an `https://` address on `linkedin.com` or one of its subdomains, with a path starting `/in/`, SHALL be accepted, up to 200 characters; anything else SHALL be refused with "Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name." An empty field SHALL clear it.

#### Scenario: Valid profile
- **WHEN** the owner saves `https://www.linkedin.com/in/jane-doe`
- **THEN** it is saved and shown as a link on the public page

#### Scenario: Other site
- **WHEN** the owner saves `https://example.com/in/jane` or `javascript:alert(1)`
- **THEN** it is refused with the message and nothing changes

### Requirement: The public page shows the author
The public newsletter page SHALL show an author block with the picture, the name and a link to the LinkedIn profile, whichever the owner has set. The link SHALL open in a new tab with `rel="noopener"`. With none set the page SHALL show no author block.

#### Scenario: Author block
- **WHEN** the owner has set a name, a picture and a LinkedIn profile
- **THEN** the public page shows the picture, the name and a `LinkedIn` link to the profile

#### Scenario: No author details
- **WHEN** none are set
- **THEN** the public page shows no author block

#### Scenario: Account deleted
- **WHEN** the owner's account is deleted
- **THEN** the picture files are deleted with the rest of the newsletter

### Requirement: Visitors can switch between light and dark
The overview page, every edition page and the sign-up page SHALL offer a control that switches the page between the light and the dark theme. It SHALL be reachable by keyboard with a visible focus outline, and have an accessible name that says which theme it switches to. Without a choice, the operator's theme (`APP_THEME` or the saved theme) SHALL apply, including `system`. The choice SHALL apply at once and SHALL NOT change any setting on the server.

#### Scenario: Switch
- **WHEN** a visitor on the overview page in the light theme activates the control
- **THEN** the page is dark at once, and the control now offers the light theme

#### Scenario: Operator default
- **WHEN** a visitor who never used the control opens a page while the operator's theme is `dark`
- **THEN** the page is dark and the control offers the light theme

#### Scenario: System default
- **WHEN** the operator's theme is `system`, the browser prefers dark, and the visitor never used the control
- **THEN** the page is dark and the control offers the light theme

#### Scenario: Keyboard
- **WHEN** a visitor focuses the control and presses Enter or Space
- **THEN** the theme switches and focus stays on the control

#### Scenario: Logo follows
- **WHEN** the visitor switches to dark
- **THEN** the brand header and footer show the dark-surface logo variant

### Requirement: The visitor's theme choice is remembered
The visitor's choice SHALL be kept in the browser, used on later visits to every public newsletter page, and applied before the page is first painted, so the other theme does not flash.

#### Scenario: Remembered across pages
- **WHEN** a visitor chose dark on the overview page and opens an edition page
- **THEN** the edition page is dark from its first paint

#### Scenario: Storage unavailable
- **WHEN** the browser refuses to store the choice
- **THEN** the page still switches for the current visit and nothing breaks

### Requirement: A switched theme leaves the edition's content as sent
On the edition page the theme SHALL change the page around the content (background, text, header, footer, links and the box's frame), and SHALL NOT recolour the edition's own content, which stays as sent and stays readable.

#### Scenario: Dark edition page
- **WHEN** a visitor switches an edition page to dark
- **THEN** the page around the content is dark, the content box keeps the colours it was sent with, and its text stays readable
