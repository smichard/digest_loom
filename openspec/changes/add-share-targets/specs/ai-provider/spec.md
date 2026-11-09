## MODIFIED Requirements

### Requirement: Instructions with a default
The Social Media menu SHALL have an `Instructions` section with one tab per selected network, in alphabetical order. Each tab SHALL hold that network's instructions, which every generation of a text for that network uses as the system prompt. Until a network's instructions are saved, its tab SHALL show that network's default instructions, which are also used. Each tab SHALL offer a way to return to its default. Instructions of a deselected network SHALL be kept.

#### Scenario: One tab per selected network
- **WHEN** LinkedIn and Threads are selected and a reader opens the Social Media menu
- **THEN** the `Instructions` section shows the tabs `LinkedIn` and `Threads`, and ticking `Bluesky` adds a `Bluesky` tab without a reload

#### Scenario: Default instructions
- **WHEN** no LinkedIn instructions are saved and a reader opens the LinkedIn tab
- **THEN** the text box shows the default instructions, which ask for:
  - A friendly LinkedIn post written from a technology professional's perspective, faithful to the article.
  - At most three paragraphs, each at most three sentences.
  - At most five emojis and no buzzwords or typical AI wording.
  - No em dashes and no false contrasts such as "this is not about X, it is about Y".
  - 3 to 4 hashtags, with the article link on the last line.

#### Scenario: Default instructions for the shorter networks
- **WHEN** no instructions are saved for Bluesky, Mastodon or Threads and a reader opens their tabs
- **THEN** each shows default instructions with the same faithfulness, tone and wording rules as LinkedIn, and a length limit that includes the article link: at most 300 characters for Bluesky, and at most 500 characters for Mastodon and Threads

#### Scenario: Custom prompt used
- **WHEN** a reader saves custom Mastodon instructions and a post is added with Mastodon selected
- **THEN** the request for the Mastodon text carries the custom instructions as its system prompt

#### Scenario: Back to default
- **WHEN** a reader chooses to use the default in the Threads tab and saves
- **THEN** no custom Threads instructions are saved, the Threads default is shown and used, and the other networks' instructions are unchanged

#### Scenario: Existing custom prompt
- **WHEN** a user saved custom instructions before this change and opens the Social Media menu
- **THEN** the LinkedIn tab shows those instructions and they are used for LinkedIn texts

### Requirement: AI settings are saved on the server
Saving the Social Media menu SHALL store the selected networks, the Mastodon instance, the provider, endpoint, model, key and each network's instructions in the application's persistent storage, so they apply on every device and survive a container restart. Invalid input SHALL be rejected with an error next to the field and nothing saved.

#### Scenario: Restart
- **WHEN** AI settings are saved and the container is recreated with the same storage volume
- **THEN** the Social Media menu shows the same networks, Mastodon instance, provider, endpoint, model, instructions and that a key is saved

#### Scenario: Unknown provider
- **WHEN** a save request names a provider other than the four offered
- **THEN** it is rejected and the saved settings are unchanged
