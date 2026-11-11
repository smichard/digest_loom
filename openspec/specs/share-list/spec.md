# share-list Specification

## Purpose
Lets a reader collect starred posts they want to pass on, get an AI-drafted post for each one and each selected network, adjust the texts and hand them to the networks.

## Requirements

### Requirement: Starred posts can be added to the share list
Clicking a starred post's share button SHALL add that post to the share list. The list is one list for the whole installation, kept on the server. Clicking the share button of a post that is already listed SHALL remove it from the share list, together with its text. The button SHALL show whether the post is in the share list.

#### Scenario: Add a post
- **WHEN** a reader clicks the share button on a starred post that is not in the share list
- **THEN** the post is added to the share list and the button shows it as listed without a page reload

#### Scenario: Second click removes
- **WHEN** a reader clicks the share button on a post that is already in the share list
- **THEN** the post and its text are removed from the share list and the button shows it as not listed, without a page reload

#### Scenario: Repeated add request
- **WHEN** a request asks to add a URL that is already in the share list
- **THEN** the share list keeps one entry for that post and its text is unchanged

#### Scenario: Only starred posts can be added
- **WHEN** a request asks to add a URL that is not a starred post
- **THEN** the request is rejected and the share list is unchanged

#### Scenario: Request fails
- **WHEN** the server does not accept the add or remove request
- **THEN** the button returns to its previous state

### Requirement: Share list entries are independent of stars
A share list entry SHALL keep its own copy of the post's title, description, feed, publication time and thumbnail. Unstarring a post or pruning old posts SHALL NOT remove or change its share list entry.

#### Scenario: Unstar a shared post
- **WHEN** a post in the share list is unstarred
- **THEN** it is still listed in the share view with its thumbnail and text

### Requirement: Share view at /share
The application SHALL serve the share view at `/share` in the posts views' two-pane layout, also under a proxy sub-path. Each entry SHALL be shown as the list view shows a post, most recently added first. Next to it (below it on narrow screens) SHALL be one tab per selected network, in alphabetical order, each holding that network's text in an editable text box. A `« Back` link in the left pane SHALL return to the starred view when the view was opened from there, and to the home page otherwise.

#### Scenario: Open the share view
- **WHEN** a reader opens `/share` with two posts in the share list
- **THEN** both posts are shown in list view style, each with its network tabs and text box, the most recently added first

#### Scenario: One tab per selected network
- **WHEN** Bluesky, LinkedIn and Threads are selected and a reader opens `/share`
- **THEN** each entry shows the tabs `Bluesky`, `LinkedIn` and `Threads` in that order, the first tab is open, and choosing another tab shows that network's text

#### Scenario: Deselected network
- **WHEN** an entry has a Threads text and the reader deselects Threads
- **THEN** the entry shows no Threads tab, and the Threads text is shown again once Threads is selected again

#### Scenario: Back to the starred view
- **WHEN** a reader opens the share view from the starred view's sidebar and clicks `« Back`
- **THEN** the starred view opens

#### Scenario: Back to the home page
- **WHEN** a reader opens the share view from the home page's sidebar, or directly at `/share`, and clicks `« Back`
- **THEN** the home page opens

#### Scenario: Empty share list
- **WHEN** a reader opens `/share` and the share list is empty
- **THEN** a message explains that posts are added with the share button on starred posts

### Requirement: Post text is generated once by AI
Adding a post SHALL start generating one text in the background for each network selected at that moment, with the configured AI provider and that network's instructions. Each text SHALL be a separate request counting as one AI generation. The request SHALL include the post's title, feed name, description and URL. A successful text SHALL be stored and SHALL NOT be generated again. While a text is being generated its tab SHALL show that, and SHALL show the text once ready without a manual reload.

#### Scenario: Text appears
- **WHEN** LinkedIn and Bluesky are selected, a post is added and the AI provider returns texts
- **THEN** the share view shows the LinkedIn text in the LinkedIn tab and the Bluesky text in the Bluesky tab

#### Scenario: Only selected networks
- **WHEN** only LinkedIn and Threads are selected and a post is added
- **THEN** two requests are sent to the AI provider, one with the LinkedIn instructions and one with the Threads instructions, two generations are counted, and no Bluesky or Mastodon text is generated

#### Scenario: No second generation
- **WHEN** a post already has a generated text for a network and the share view is opened again or the post is added again
- **THEN** no new request is sent to the AI provider for that network and the text is unchanged

#### Scenario: In progress
- **WHEN** the share view is open while a post's Threads text is still being generated
- **THEN** the Threads tab shows that the text is being generated and its text box is filled once generation finishes

#### Scenario: Limit reached part way
- **WHEN** a user has one generation left today, three networks are selected and a post is added
- **THEN** the first network's text is generated, and the other two tabs show the limit message with `Retry`

### Requirement: Failed generation can be retried
When generating a network's text fails, for example because no AI provider is set up, the key is rejected or the provider cannot be reached, that network's tab SHALL show a short reason and a `Retry` button. Retry SHALL start generating that network's text again and count as one generation. Retry SHALL NOT be offered for a text that was generated successfully. A failure of one network's text SHALL NOT affect the other texts of the entry.

#### Scenario: Provider not set up
- **WHEN** a post is added and no API key is saved
- **THEN** each selected network's tab shows that the AI provider must be set up in Settings → AI, and offers `Retry`

#### Scenario: Retry after fixing the key
- **WHEN** a reader saves a working API key and clicks `Retry` in a failed tab
- **THEN** that network's text is generated and shown

#### Scenario: One network fails
- **WHEN** the Mastodon text fails and the LinkedIn text was generated
- **THEN** the LinkedIn tab shows its text and `Share on LinkedIn` is enabled, and the Mastodon tab shows the reason and `Retry`

#### Scenario: Retry is refused for a generated text
- **WHEN** a retry is requested for a network whose text was already generated
- **THEN** the request is rejected and the text is unchanged

### Requirement: Post text can be edited
The reader SHALL be able to change the text in each network's text box. Changes SHALL be saved on the server for that network only, so they are still shown after a reload and on other devices. A save failure SHALL be shown next to the text box.

#### Scenario: Edit and reload
- **WHEN** a reader changes a post's Bluesky text, waits for it to be saved and reloads the share view
- **THEN** the changed Bluesky text is shown and the post's other texts are unchanged

### Requirement: Posts can be removed from the share list
Each entry SHALL have a `Remove` button that deletes the entry and its text from the share list. Removing SHALL NOT unstar the post. A removed post SHALL be able to be added again, which generates a new text.

#### Scenario: Remove
- **WHEN** a reader clicks `Remove` on an entry
- **THEN** the entry disappears from the share view and stays gone after a reload, and the post is still starred

### Requirement: Share list survives a container restart
The share list, including generated and edited texts, SHALL be kept in the application's persistent storage, so it is unchanged after the container is recreated with the same storage volume.

#### Scenario: Restart
- **WHEN** posts are in the share list and the container is recreated with the same storage volume
- **THEN** the share view shows the same entries and texts

### Requirement: Share list changes are protected against cross-site requests
Requests that add, edit, retry or remove share list entries SHALL be rejected when they lack a valid CSRF token.

#### Scenario: Request without token
- **WHEN** a request to add a post arrives without a valid CSRF token
- **THEN** it is rejected and the share list is unchanged

### Requirement: The share list is per user
Adding, editing, retrying and removing share list entries, and the share view, SHALL apply to the signed-in user only. Only the user's own starred posts SHALL be addable.

#### Scenario: Own list only
- **WHEN** user A adds a post to their share list and user B opens `/share`
- **THEN** user B doesn't see it

#### Scenario: Another user's star
- **WHEN** user B sends `POST /share` with the URL of a post only user A has starred
- **THEN** the request is rejected as "not starred" and nothing is added

### Requirement: Generation uses the owner's AI settings
The background generation of a share text SHALL use the provider, endpoint, model and API key of the user who owns the share list entry, and that user's instructions for the text's network.

#### Scenario: Two keys
- **WHEN** user A has an OpenAI key and user B an Anthropic key, and both add a post
- **THEN** user A's texts are requested from OpenAI with user A's key, and user B's from Anthropic with user B's key

#### Scenario: Owner without a key
- **WHEN** user B has no AI settings and adds a post, while user A has a saved key
- **THEN** user B's texts fail with "Set up an AI provider in Settings → AI." and user A's key is not used

#### Scenario: Network instructions
- **WHEN** a user has saved custom Threads instructions and adds a post with Threads selected
- **THEN** the Threads request carries the custom Threads instructions as its system prompt, and the other networks' requests carry their own instructions

### Requirement: Texts for networks selected later are generated on request
When a network is selected after an entry was added, the entry's tab for that network SHALL show a `Generate` button instead of a text. Selecting a network SHALL NOT start any generation by itself. `Generate` SHALL start generating that network's text and count as one generation, as for a new entry.

#### Scenario: Network added later
- **WHEN** an entry was added with only LinkedIn selected, the reader then selects Bluesky and opens `/share`
- **THEN** the entry's Bluesky tab shows `Generate`, `Share on Bluesky` is disabled, and no request has been sent to the AI provider

#### Scenario: Generate
- **WHEN** the reader clicks `Generate` in that Bluesky tab
- **THEN** the tab shows that the text is being generated, and then shows the Bluesky text

#### Scenario: Generate for a network that isn't selected
- **WHEN** a generate request names a network that the user hasn't selected
- **THEN** it is rejected and no request is sent to the AI provider

### Requirement: Existing texts are kept on upgrade
Upgrading SHALL keep every existing share text, including its edits and failure state, as the entry's LinkedIn text.

#### Scenario: Upgrade
- **WHEN** an installation with share list entries is upgraded and the migrations run
- **THEN** each entry shows its previous text, status and failure reason in the LinkedIn tab, and no request is sent to the AI provider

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

### Requirement: The share list needs a plan with sharing
While billing is active, the share list SHALL be available only on a plan that includes sharing. On another plan, the share list link and the starred posts' share buttons SHALL be absent, and `/share` SHALL show the upgrade note "The share list is part of <paid plan name>." with a link to the Plan menu instead of the entries. Without billing, every account SHALL have the share list.

#### Scenario: Starter
- **WHEN** billing is active and a Starter user opens the starred view
- **THEN** no share button and no share list link is shown

#### Scenario: Share view on Starter
- **WHEN** a Starter user opens `/share`
- **THEN** the page shows "The share list is part of Pro." with a link to the Plan menu, and no entries

#### Scenario: Pro
- **WHEN** a Pro user opens the starred view
- **THEN** each starred post has its share button and the share list link is shown

#### Scenario: Self-hosted
- **WHEN** billing is not active
- **THEN** every account has the share list

### Requirement: Share list changes are refused without sharing
On a plan without sharing, adding an entry, editing a text and generating or retrying a text SHALL be refused with the upgrade note, and nothing SHALL change. Removing an entry SHALL still be allowed. The entries and their texts SHALL be kept untouched.

#### Scenario: Refused request
- **WHEN** a Starter user sends a request to add a starred post, edit a text or retry a text
- **THEN** it is refused with "The share list is part of Pro." and nothing changes

#### Scenario: Removing still works
- **WHEN** a Starter user who kept entries from Pro sends a request to remove one
- **THEN** the entry is removed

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
