# Spec Delta

## MODIFIED Requirements

### Requirement: The archive is published only when the user turns it on
The Newsletter settings menu SHALL have a `Publish past editions online` toggle, off by default. While it is off, or while the newsletter has no name, the archive pages SHALL return 404. While it is on, the menu SHALL show the archive's link `<APP_URL>/newsletter/<id>/<name>`, where `<id>` is the newsletter's ID and `<name>` its name in URL form. Turning it off SHALL keep every edition's published state.

#### Scenario: Off by default
- **WHEN** a user named their newsletter "Running On Clouds", which has the ID `k3x9m2q7wz4a`, and never turned on the toggle
- **THEN** `/newsletter/k3x9m2q7wz4a/running-on-clouds` returns 404

#### Scenario: Turned on
- **WHEN** the user turns on `Publish past editions online`
- **THEN** the menu shows the link to `/newsletter/k3x9m2q7wz4a/running-on-clouds` and the page loads without signing in

### Requirement: A published edition can be read online
`/newsletter/<id>/<name>/<number>` SHALL show a published edition's content as it was sent, with a link back to the archive page. It SHALL NOT contain the personal unsubscribe link or any recipient's data. A hidden, unsent or unknown edition SHALL return 404.

#### Scenario: Read an edition
- **WHEN** a visitor opens edition 3 from the archive page
- **THEN** the edition's content as sent is shown with a link back to the list, and no unsubscribe link

#### Scenario: Hidden edition
- **WHEN** a visitor requests `/newsletter/k3x9m2q7wz4a/running-on-clouds/2` while edition 2 is hidden
- **THEN** the response is 404

## REMOVED Requirements

### Requirement: A renamed newsletter's old archive links redirect
**Reason**: Archive links no longer contain a handle that a rename could change; the newsletter is found by its ID.
**Migration**: Use the `<id>` form. A link whose name part is outdated is redirected, see "The name in the archive address is decorative".

## ADDED Requirements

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
