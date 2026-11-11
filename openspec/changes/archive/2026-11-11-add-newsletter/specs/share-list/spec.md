## ADDED Requirements

### Requirement: Entries can be added to the newsletter
When newsletters are available, each share list entry SHALL have an `Add to newsletter` button next to `Remove`. Clicking it SHALL add the post to the user's current newsletter edition without a page reload. The button SHALL show `In newsletter` for a post in the current edition, and `Sent in edition <number>` and be disabled for a post in a sent edition.

#### Scenario: Add
- **WHEN** a user clicks `Add to newsletter` on a share list entry
- **THEN** the post is in the current edition's link section and the button shows `In newsletter`

#### Scenario: Already sent
- **WHEN** a share list entry's post was sent in edition 2
- **THEN** its button shows `Sent in edition 2` and is disabled

#### Scenario: Removed from the edition
- **WHEN** a post is removed from the current edition on the newsletter page
- **THEN** its share list button shows `Add to newsletter` again
