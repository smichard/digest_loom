# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: Networks are selected in the Social Media menu`
- TO: `### Requirement: Networks are selected in the Social Networks menu`

## MODIFIED Requirements

### Requirement: Networks are selected in the Social Networks menu
The Social Networks menu SHALL show a checkbox for each supported network at the top of the menu, in alphabetical order from top to bottom: `Bluesky`, `LinkedIn`, `Mastodon`, `Threads`. The selection SHALL be saved on the server per user with the rest of the menu. Until a selection is saved, only `LinkedIn` SHALL be selected. Saving with no network selected SHALL be rejected with an error next to the checkboxes and nothing saved.

#### Scenario: Default selection
- **WHEN** a user who never saved a network selection opens the Social Networks menu
- **THEN** the checkboxes `Bluesky`, `LinkedIn`, `Mastodon` and `Threads` are shown in that order at the top of the menu, and only `LinkedIn` is ticked

#### Scenario: Save a selection
- **WHEN** a user ticks `Bluesky` and `Threads`, unticks `LinkedIn` and saves
- **THEN** after a reload only `Bluesky` and `Threads` are ticked, on every device

#### Scenario: Nothing selected
- **WHEN** a user unticks every network and saves
- **THEN** an error says that at least one network must be selected, and the saved selection is unchanged

#### Scenario: Unknown network
- **WHEN** a save request names a network other than the four offered
- **THEN** it is rejected and the saved settings are unchanged

#### Scenario: Selection is per user
- **WHEN** user A selects `Bluesky` only and user B opens the Social Networks menu
- **THEN** user B's selection is unchanged

### Requirement: Mastodon needs an instance address
When `Mastodon` is ticked, the Social Networks menu SHALL show a field for the Mastodon instance address directly below the checkboxes. The field SHALL be required while `Mastodon` is selected. It SHALL accept only an `https` URL made of a host and an optional port, with an optional trailing slash that is removed. A path, query, fragment or user info SHALL be rejected. The saved address SHALL be kept when `Mastodon` is unticked.

#### Scenario: Field appears
- **WHEN** a user ticks `Mastodon`
- **THEN** an instance address field appears below the checkboxes, without saving or reloading

#### Scenario: Valid address
- **WHEN** a user enters `https://mastodon.social/` and saves
- **THEN** `https://mastodon.social` is saved and shown after a reload

#### Scenario: Missing address
- **WHEN** a user ticks `Mastodon`, leaves the address empty and saves
- **THEN** an error is shown next to the field and nothing is saved

#### Scenario: Address with a path
- **WHEN** a user enters `https://mastodon.social/share` or `http://mastodon.social`
- **THEN** saving shows an error that only `https://` and the instance's host are expected, and nothing is saved
