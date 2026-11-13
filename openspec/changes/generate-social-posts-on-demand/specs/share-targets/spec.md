# Spec Delta

## ADDED Requirements

### Requirement: Text generation on add can be switched off
The Social Media menu SHALL show an `AI-assisted draft` heading below the network checkboxes, with a toggle switch labelled `Generate texts when a post is added` under it. The toggle SHALL be on until a user saves it off. The setting SHALL be saved on the server per user with the rest of the menu.

#### Scenario: Default
- **WHEN** a user who never saved the setting opens the Social Media menu
- **THEN** the toggle is shown under the `AI-assisted draft` heading below the networks and is on

#### Scenario: Save off
- **WHEN** a user turns the toggle off and saves
- **THEN** after a reload the toggle is off, on every device

#### Scenario: Setting is per user
- **WHEN** user A turns the toggle off and user B opens the Social Media menu
- **THEN** user B's toggle is unchanged

### Requirement: Share buttons keep one fixed size
Every button below an entry's text box (`Generate for <network>`, `Share on <network>`, `Add to newsletter` and its other labels, `Remove`) SHALL have the same width. A button SHALL keep that width and position when its label or action changes.

#### Scenario: Equal widths
- **WHEN** an entry shows `Share on LinkedIn`, `Generate for Mastodon`, `Add to newsletter` and `Remove`
- **THEN** all four buttons have the same width

#### Scenario: No resize on change
- **WHEN** a reader clicks `Generate for Bluesky` and the text arrives, so the button reads `Share on Bluesky`
- **THEN** the button's width and position, and those of the other buttons, are unchanged at every step

## MODIFIED Requirements

### Requirement: Texts can be handed to the selected networks
Each share list entry SHALL have one button per selected network, in the alphabetical order of the selection. While the network's text is missing it SHALL read `Generate for <network>` and generate that text. Otherwise it SHALL read `Share on <network>`: clicking it SHALL copy the current content of that network's text box to the clipboard and open that network's post composer in a new tab with the text filled in. Afterwards the entry SHALL show "Copied. Paste it in <network> if the text is missing." A `Share on` button SHALL be disabled while its network's text is being generated, failed or empty.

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
- **THEN** each entry shows one button for LinkedIn and one for Mastodon and no other network buttons

#### Scenario: Text missing
- **WHEN** an entry has no Bluesky text and a LinkedIn text
- **THEN** its Bluesky button reads `Generate for Bluesky` and is enabled, and its LinkedIn button reads `Share on LinkedIn`

#### Scenario: Text not ready
- **WHEN** an entry's Bluesky text is being generated or failed
- **THEN** its `Share on Bluesky` button is disabled, while the buttons of networks with a ready text stay enabled
