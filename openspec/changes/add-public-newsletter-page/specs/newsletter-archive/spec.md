# Spec Delta

## MODIFIED Requirements

### Requirement: The archive is published only when the user turns it on
The Newsletter settings menu SHALL have a `Publish public page` toggle, off by default. While it is off, or while the newsletter has no name, the overview page, every edition page and the sign-up SHALL return 404. While it is on, the menu SHALL show the page's address `<APP_URL>/newsletter/<id>/<name>`. Turning it off SHALL keep every edition's published state.

#### Scenario: Off by default
- **WHEN** a user named their newsletter "Running On Clouds", which has the ID `k3x9m2q7wz4a`, and never turned on the toggle
- **THEN** `/newsletter/k3x9m2q7wz4a/running-on-clouds` returns 404

#### Scenario: Turned on
- **WHEN** the user turns on `Publish public page`
- **THEN** the menu shows the link to `/newsletter/k3x9m2q7wz4a/running-on-clouds` and the page loads without signing in

### Requirement: The archive page lists the published editions
The overview page SHALL show, top to bottom, the header image or fallback banner, the newsletter name, the description, the sign-up form and the newsletter's published sent editions, newest first, each with number, subject and sent date and a link to the edition. Drafts and hidden editions SHALL NOT be listed. At most 50 editions SHALL be listed per page, with `Newer` and `Older` links.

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

### Requirement: A published edition can be read online
`/newsletter/<id>/<name>/edition_<number>` SHALL show a published edition's content as it was sent, rendered by the same code as the owner's online view. It SHALL NOT contain the personal unsubscribe link, any tracking or any recipient's data. The page SHALL show the newsletter name linking to the overview page, the send date, links to the previous and next published editions where they exist, and a teaser `Enjoyed this issue? Subscribe` linking to the overview page's sign-up form. A hidden, unsent or unknown edition SHALL return 404, and so SHALL a malformed edition segment.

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

## ADDED Requirements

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
