## ADDED Requirements

### Requirement: The newsletter page links to the public page
While the public page is on, the newsletter page SHALL show a link labelled `View Newsletter Online` above the list of past editions. It SHALL open the public page in a new tab and SHALL NOT print the address. While the public page is off, the link SHALL NOT be shown.

#### Scenario: Public page on
- **WHEN** the owner opens the newsletter page while the public page is on
- **THEN** `View Newsletter Online` is shown above `Past editions` and opens the public page in a new tab

#### Scenario: Public page off
- **WHEN** the owner opens the newsletter page while the public page is off
- **THEN** no `View Newsletter Online` link is shown
