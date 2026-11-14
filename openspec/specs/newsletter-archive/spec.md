# newsletter-archive Specification

## Purpose
Lets a curator publish their newsletter's sent editions on a public page under an address with the newsletter's ID and name, so readers without a subscription can browse and read them.

## Requirements

### Requirement: The archive is published only when the user turns it on
The Newsletter settings menu SHALL have a `Publish public page` toggle, off by default. While it is off, or while the newsletter has no name, the overview page, every edition page and the sign-up SHALL return 404. While it is on, the menu SHALL show the page's address `<APP_URL>/newsletter/<id>/<name>`. Turning it off SHALL keep every edition's published state.

#### Scenario: Off by default
- **WHEN** a user named their newsletter "Running On Clouds", which has the ID `k3x9m2q7wz4a`, and never turned on the toggle
- **THEN** `/newsletter/k3x9m2q7wz4a/running-on-clouds` returns 404

#### Scenario: Turned on
- **WHEN** the user turns on `Publish public page`
- **THEN** the menu shows the link to `/newsletter/k3x9m2q7wz4a/running-on-clouds` and the page loads without signing in

### Requirement: The archive page lists the published editions
The overview page SHALL show, top to bottom, the header image or brand header, the newsletter name, the description, the sign-up form, the newsletter's published sent editions, newest first, each with number, subject and sent date and a link to the edition, and the page footer. The editions SHALL be shown as a list or as a gallery, as the owner chose. Drafts and hidden editions SHALL NOT be listed. At most 50 editions SHALL be listed per page, with `Newer` and `Older` links.

#### Scenario: List
- **WHEN** a newsletter with a public page has sent editions 1 to 3 and edition 2 is hidden
- **THEN** the page shows the description and the sign-up form, then editions 3 and 1 with their subjects, dates and links

#### Scenario: Nothing published yet
- **WHEN** the public page is on but no edition is published
- **THEN** the page shows the name, the description, the sign-up form and the text "No issues published yet — be there for the first one!"

#### Scenario: Unsafe introduction
- **WHEN** the description contains `<script>` or other markup
- **THEN** it is shown as text and no markup from it is rendered

#### Scenario: Large archive
- **WHEN** a newsletter has 120 published editions and a visitor opens the overview page
- **THEN** editions 120 to 71 are listed with an `Older` link, and `?page=3` lists editions 20 to 1 with a `Newer` link

#### Scenario: Page out of range
- **WHEN** a visitor requests `?page=99` for a newsletter with 3 editions
- **THEN** the response is 404

#### Scenario: Gallery
- **WHEN** the owner chose the gallery and a visitor opens a page with editions 3 and 1
- **THEN** each edition is a card with its image and its subject, linking to the edition, newest first, and the cards keep number and date as text

### Requirement: A published edition can be read online
`/newsletter/<id>/<name>/edition_<number>` SHALL show a published edition's content as it was sent, rendered by the same code as the owner's online view. It SHALL NOT contain the personal unsubscribe link, any tracking or any recipient's data. The page SHALL show the brand header, the newsletter name linking to the overview page, the page footer, the send date at the top right inside the white box that holds the content, links to the previous and next published editions where they exist, and a teaser `Enjoyed this issue? Subscribe` linking to the overview page's sign-up form. A hidden, unsent or unknown edition SHALL return 404, and so SHALL a malformed edition segment.

#### Scenario: Read an edition
- **WHEN** a visitor opens edition 3 from the overview page
- **THEN** the edition's content as sent is shown with the newsletter name linking to the overview, the send date, links to editions 2 and 4 where published, the subscribe teaser, and no unsubscribe link

#### Scenario: Hidden edition
- **WHEN** a visitor requests `/newsletter/k3x9m2q7wz4a/running-on-clouds/edition_2` while edition 2 is hidden
- **THEN** the response is 404

#### Scenario: Neighbours skip hidden editions
- **WHEN** edition 2 is hidden and a visitor reads edition 3
- **THEN** the previous link goes to edition 1

#### Scenario: First and last
- **WHEN** a visitor reads the only published edition
- **THEN** the page has no previous or next link

#### Scenario: Malformed number
- **WHEN** a visitor requests `.../edition_abc`, `.../edition_0` or `.../3`
- **THEN** the response is 404

#### Scenario: Outdated name keeps the edition
- **WHEN** a visitor requests `/newsletter/k3x9m2q7wz4a/old-name/edition_3` after a rename to "Cloud Notes"
- **THEN** they are redirected permanently to `/newsletter/k3x9m2q7wz4a/cloud-notes/edition_3`

#### Scenario: Brand frame
- **WHEN** a visitor opens edition 3 sent on 13 November 2026
- **THEN** the page shows the logo at the top left, a `Get started` link to `https://digestloom.app` at the top right, a white content box with `Nov 13, 2026` at its top right, the content as sent, and the footer

#### Scenario: Sent before this change
- **WHEN** a visitor opens an edition sent before the mail carried the date line
- **THEN** it is shown in the same frame, with the date once, in the box

### Requirement: Single editions can be published or hidden
While the archive is public, each sent edition on the newsletter page SHALL have a button that reads `Hide` for a published edition and `Publish` for a hidden one, and switches it. Sent editions SHALL be published by default. Publishing or hiding SHALL change only whether the edition appears in the archive. While the archive is not public, the button SHALL NOT be shown.

#### Scenario: Hide
- **WHEN** a user clicks `Hide` on the published edition 2
- **THEN** the button shows `Publish` and edition 2 is no longer in the archive

#### Scenario: Default
- **WHEN** a user with a public archive sends edition 4
- **THEN** edition 4 is in the archive and its button shows `Hide`

#### Scenario: Archive not public
- **WHEN** the archive toggle is off
- **THEN** the past editions on the newsletter page have no `Publish` or `Hide` button

#### Scenario: Other user
- **WHEN** a user tries to publish or hide another user's edition
- **THEN** the response is 404 and nothing changes

### Requirement: The archive follows the newsletter's availability
The archive pages SHALL return 404 while the installation offers no newsletters, while the user's account is suspended, or while billing is active and the user's plan doesn't include newsletters. The archive's settings and each edition's published state SHALL be kept, so the archive is back unchanged after an upgrade. Deleting the account SHALL remove the archive.

#### Scenario: Suspended account
- **WHEN** the account of a newsletter with a public archive is suspended
- **THEN** its archive pages return 404

#### Scenario: Plan without newsletters
- **WHEN** a Publisher user with a public archive goes back to Pro
- **THEN** the archive pages return 404, and after upgrading to Publisher again they show the same published editions

### Requirement: The archive is found by the newsletter's ID
Archive pages SHALL be looked up by `<id>` alone, so newsletters with the same name never share a page. A request with an unknown ID SHALL return 404. The old `/n/<handle>` paths SHALL return 404.

#### Scenario: Same name
- **WHEN** two newsletters are named "Weekly Links" and both archives are public
- **THEN** each archive page shows only its own editions, under its own ID

#### Scenario: Unknown ID
- **WHEN** a visitor requests `/newsletter/aaaaaaaaaaaa/anything`
- **THEN** the response is 404

#### Scenario: Old handle path
- **WHEN** a visitor requests `/n/running_on_clouds`
- **THEN** the response is 404

### Requirement: The name in the archive address is decorative
`<name>` SHALL be the newsletter's current name lower-cased, with letters reduced to a-z and every run of other characters turned into one hyphen, or `newsletter` when nothing is left. A request with another name, or none, SHALL be redirected permanently to the same page with the current name, while the archive is public. An edition address keeps its number in the redirect.

#### Scenario: Renamed newsletter
- **WHEN** "Running On Clouds" was renamed to "Cloud Notes" and a visitor opens `/newsletter/k3x9m2q7wz4a/running-on-clouds/3`
- **THEN** they are redirected permanently to `/newsletter/k3x9m2q7wz4a/cloud-notes/3`

#### Scenario: Missing name
- **WHEN** a visitor opens `/newsletter/k3x9m2q7wz4a`
- **THEN** they are redirected permanently to `/newsletter/k3x9m2q7wz4a/cloud-notes`

#### Scenario: Name without letters
- **WHEN** a newsletter is named "!!!" and a visitor opens its archive
- **THEN** the address ends in `/newsletter`, as in `/newsletter/k3x9m2q7wz4a/newsletter`

#### Scenario: Not public
- **WHEN** the archive is off and a visitor requests it with an outdated name
- **THEN** the response is 404, not a redirect

### Requirement: Edition numbers stay stable
An edition's number SHALL be stored with it and SHALL NOT change or be reused. The edition address SHALL stay valid for as long as the edition is published.

#### Scenario: Numbers stay
- **WHEN** edition 3 is hidden and published again
- **THEN** it is still at `edition_3`, and the next edition sent is numbered 4

### Requirement: Public pages revalidate on every request
The overview and edition pages SHALL be cacheable by shared caches but revalidated on each request, so a hidden edition, a changed description or image, or a switched-off page takes effect at once.

#### Scenario: Description changed
- **WHEN** the owner changes the description and a visitor reloads the page
- **THEN** the visitor sees the new description

#### Scenario: Unchanged page
- **WHEN** a client repeats a request with the `ETag` it received and nothing changed
- **THEN** the response is 304 without a body

### Requirement: The owner chooses how editions are shown
The Newsletter settings menu SHALL have an `Editions layout` choice with `List` and `Gallery`, `List` by default, saved with the other public page settings. A gallery card SHALL show an image, the subject and the edition's number and sent date. The image SHALL be the first link picture of the edition, or a neutral brand placeholder when it has none. Only the owner SHALL be able to change the choice, and it SHALL be part of the account export.

#### Scenario: Default
- **WHEN** an owner who never touched the setting opens the public page
- **THEN** the editions are listed as before

#### Scenario: Switch to gallery
- **WHEN** the owner chooses `Gallery` and saves
- **THEN** the public page shows each published edition as a card with image and subject

#### Scenario: Edition without a picture
- **WHEN** a gallery edition has no link with a picture
- **THEN** its card shows the placeholder, not a broken image

#### Scenario: Invalid value
- **WHEN** a request sends another value than `list` or `gallery`
- **THEN** it is refused and the setting stays

### Requirement: The author's LinkedIn link is an icon
On the overview page, the author's LinkedIn link SHALL be shown as the Font Awesome LinkedIn brand icon instead of the word `LinkedIn`, linking to the same address in a new tab, keyboard-focusable with a visible focus outline and named `LinkedIn` for assistive technology, announced once. The icon SHALL follow the page's text colour in both themes. Without a LinkedIn address nothing SHALL be shown.

#### Scenario: Icon shown
- **WHEN** the author has a LinkedIn address and a visitor opens the overview page
- **THEN** the author block shows the LinkedIn icon and the text `LinkedIn` is not visible

#### Scenario: Same target
- **WHEN** a visitor activates the icon
- **THEN** the author's LinkedIn address opens in a new tab

#### Scenario: Accessible name
- **WHEN** a screen reader reaches the icon link
- **THEN** it announces a link named `LinkedIn`, once

#### Scenario: Both themes
- **WHEN** a visitor switches between light and dark
- **THEN** the icon stays visible against the background in both

#### Scenario: No address
- **WHEN** the author has no LinkedIn address
- **THEN** no icon and no link are shown
