# share-targets Specification

## Purpose
Lets a reader choose the social networks they share to, and hands each share text to that network's post composer.

## Requirements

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

### Requirement: Texts can be handed to the selected networks
Each share list entry SHALL have a `Share on <network>` button for each selected network, in the alphabetical order of the selection. Clicking it SHALL copy the current content of that network's text box to the clipboard and open that network's post composer in a new tab with the text filled in. Afterwards the entry SHALL show "Copied. Paste it in <network> if the text is missing." A button SHALL be disabled while its network's text is missing, being generated, failed or empty.

#### Scenario: Share on Bluesky
- **WHEN** Bluesky is selected and a reader clicks `Share on Bluesky` on an entry with a Bluesky text
- **THEN** the Bluesky text is on the clipboard and a new tab opens `https://bsky.app/intent/compose` with that text as the `text` parameter

#### Scenario: Share on Threads
- **WHEN** Threads is selected and a reader clicks `Share on Threads`
- **THEN** the Threads text is on the clipboard and a new tab opens `https://www.threads.com/intent/post` with that text as the `text` parameter

#### Scenario: Share on Mastodon
- **WHEN** Mastodon is selected with the instance `https://mastodon.social` and a reader clicks `Share on Mastodon`
- **THEN** the Mastodon text is on the clipboard and a new tab opens `https://mastodon.social/share` with that text as the `text` parameter

#### Scenario: Share on LinkedIn
- **WHEN** LinkedIn is selected and a reader clicks `Share on LinkedIn`
- **THEN** the LinkedIn text is on the clipboard and a new tab opens LinkedIn's composer with that text, as before this change

#### Scenario: Edited text is shared
- **WHEN** a reader changes the Threads text and clicks `Share on Threads` before the change is saved
- **THEN** the changed text is copied and filled in, and the change is saved

#### Scenario: Only selected networks
- **WHEN** only LinkedIn and Mastodon are selected
- **THEN** each entry shows `Share on LinkedIn` and `Share on Mastodon` and no other share buttons

#### Scenario: Text not ready
- **WHEN** an entry's Bluesky text is being generated, failed or was never generated
- **THEN** its `Share on Bluesky` button is disabled, while the buttons of networks with a ready text stay enabled
