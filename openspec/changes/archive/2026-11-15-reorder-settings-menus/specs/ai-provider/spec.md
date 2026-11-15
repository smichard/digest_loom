# Spec Delta

## MODIFIED Requirements

### Requirement: Instructions with a default
The Social Networks menu SHALL have an `Instructions` section with one tab per selected network, in alphabetical order. Each tab SHALL hold that network's instructions, which every generation of a text for that network uses as the system prompt. Until a network's instructions are saved, its tab SHALL show that network's default instructions, which are also used. Each tab SHALL offer a way to return to its default. Instructions of a deselected network SHALL be kept.

#### Scenario: One tab per selected network
- **WHEN** LinkedIn and Threads are selected and a reader opens the Social Networks menu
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
- **WHEN** a user saved custom instructions before this change and opens the Social Networks menu
- **THEN** the LinkedIn tab shows those instructions and they are used for LinkedIn texts

### Requirement: AI settings are saved on the server
Saving the Social Networks menu SHALL store the selected networks, the Mastodon instance and each network's instructions, and saving the AI menu SHALL store the provider, endpoint, model and key, in the application's persistent storage, so they apply on every device and survive a container restart. Invalid input SHALL be rejected with an error next to the field and nothing saved.

#### Scenario: Restart
- **WHEN** AI settings are saved and the container is recreated with the same storage volume
- **THEN** the Social Networks menu shows the same networks, Mastodon instance and instructions, and the AI menu shows the same provider, endpoint, model and that a key is saved

#### Scenario: Unknown provider
- **WHEN** a save request names a provider other than the four offered
- **THEN** it is rejected and the saved settings are unchanged

#### Scenario: Saved values survive the move
- **WHEN** a user saved a provider, model, key and networks before the AI menu existed, and the application is updated
- **THEN** the AI menu shows that provider and model with "key saved", the Social Networks menu shows those networks and instructions, and nothing is entered again

#### Scenario: Saving one menu keeps the other's values
- **WHEN** a user saves the AI menu with a new model
- **THEN** the selected networks, the Mastodon instance and the instructions are unchanged, and the reverse holds when the Social Networks menu is saved

### Requirement: The API key is bound to its endpoint
The effective endpoint SHALL be the fixed URL for `OpenAI`, `Anthropic` and `OpenRouter`, and the entered endpoint without a trailing slash for `OpenAI compatible`. When a save of the Social Networks menu changes the effective endpoint and carries no new API key, the saved key SHALL be removed. When the save carries a new key, the new key SHALL be saved. When the effective endpoint does not change, the saved key SHALL be kept as before.

#### Scenario: Endpoint changed without a new key
- **WHEN** a key is saved for `OpenAI` and a reader switches to `OpenAI compatible` with endpoint `https://evil.example/v1`, leaves the key field empty and saves
- **THEN** no key is saved, and the menu shows that no key is set

#### Scenario: No key sent to the new endpoint
- **WHEN** the endpoint was changed as in the previous scenario and a post is added to the share list
- **THEN** the request to `https://evil.example/v1` carries no `Authorization` header and no `x-api-key` header, since an `OpenAI compatible` endpoint may run without a key

#### Scenario: Compatible endpoint changed without a new key
- **WHEN** a key is saved for `OpenAI compatible` with endpoint `http://ollama:11434/v1` and a reader changes the endpoint to `http://other:11434/v1`, leaves the key field empty and saves
- **THEN** no key is saved

#### Scenario: Endpoint changed with a new key
- **WHEN** a key is saved for `OpenAI` and a reader switches to `Anthropic`, enters a new key and saves
- **THEN** the new key is saved

#### Scenario: Same effective endpoint
- **WHEN** a key is saved for `OpenAI` and a reader switches to `OpenAI compatible` with endpoint `https://api.openai.com/v1/`, leaves the key field empty and saves
- **THEN** the saved key is unchanged

#### Scenario: Only model or instructions changed
- **WHEN** a key is saved and a reader changes only the model or the instructions and saves
- **THEN** the saved key is unchanged

### Requirement: The settings page warns before the key is removed
When a key is saved, the key field is empty, "Remove saved key" is not ticked and the provider or endpoint in the form gives a different effective endpoint than the saved one, the Social Networks menu SHALL show a note that saving removes the saved key unless a new one is entered. After saving, the menu SHALL show whether a key is still saved.

#### Scenario: Warning shown
- **WHEN** a key is saved and a reader selects a provider with a different effective endpoint
- **THEN** a note below the key field says that saving removes the saved key unless a new one is entered

#### Scenario: No warning for the same endpoint
- **WHEN** a key is saved and a reader changes only the model
- **THEN** no such note is shown

#### Scenario: State after saving
- **WHEN** the reader saves after the warning without entering a key
- **THEN** the menu shows "No key saved." without a manual page reload
