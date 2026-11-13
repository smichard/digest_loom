## ADDED Requirements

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

## MODIFIED Requirements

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
