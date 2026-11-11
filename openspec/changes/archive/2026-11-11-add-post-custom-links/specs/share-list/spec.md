# Spec Delta

## ADDED Requirements

### Requirement: The share list shows custom links
Each entry of the share list SHALL show the user's custom links of its post as a compact group, set apart from the original link, opening in a new tab with `rel="noopener noreferrer"`. Links added or changed later SHALL show on the next page load.

#### Scenario: Entry with links
- **WHEN** a post with two custom links is on the share list
- **THEN** its entry shows both links with their labels

#### Scenario: Entry without links
- **WHEN** an entry's post has no custom link
- **THEN** the entry looks as it does today

#### Scenario: Link added later
- **WHEN** a user adds a link to a post that is already on the share list and reloads the share list
- **THEN** the entry shows the new link
