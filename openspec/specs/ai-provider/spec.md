# ai-provider Specification

## Purpose
Lets an operator connect the installation to a generative AI provider and set the instructions (system prompt) used to draft share texts, from the settings page.

## Requirements

### Requirement: Provider choice sets the API endpoint
The AI menu SHALL offer the providers `OpenAI`, `Anthropic`, `OpenRouter` and `OpenAI compatible`. For the first three the endpoint SHALL be fixed and shown read-only. For `OpenAI compatible` an endpoint field SHALL be shown and SHALL be required. It SHALL accept an `http` or `https` URL.

#### Scenario: Fixed endpoints
- **WHEN** a reader selects `OpenAI`, `Anthropic` or `OpenRouter`
- **THEN** the endpoint shown is `https://api.openai.com/v1`, `https://api.anthropic.com/v1` or `https://openrouter.ai/api/v1` respectively, and it cannot be edited

#### Scenario: Compatible endpoint
- **WHEN** a reader selects `OpenAI compatible`
- **THEN** an editable endpoint field is shown, and saving with it empty or not an http(s) URL shows an error next to it and saves nothing

### Requirement: A model is required
The AI menu SHALL have a model field that is sent to the provider as the model name. Saving with an empty model SHALL show an error and save nothing.

#### Scenario: Empty model
- **WHEN** a reader clears the model field and saves
- **THEN** an error is shown next to the model field and the saved settings are unchanged

### Requirement: The API key is write-only
The AI menu SHALL have an API key field. A saved key SHALL never be sent to the browser. The menu SHALL show whether a key is saved. Saving with the key field empty SHALL keep the saved key. The menu SHALL offer a way to remove the saved key.

#### Scenario: Key not echoed
- **WHEN** a key is saved and a reader opens the AI menu
- **THEN** the page shows that a key is saved, the key field is empty, and the key does not appear anywhere in the page data

#### Scenario: Keep the key
- **WHEN** a key is saved and a reader changes only the model and saves
- **THEN** the saved key is unchanged

#### Scenario: Remove the key
- **WHEN** a reader chooses to remove the saved key and saves
- **THEN** no key is saved and the menu shows that no key is set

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

### Requirement: Provider requests do not follow redirects
Requests to the AI provider SHALL NOT follow HTTP redirects. A redirect response SHALL be treated as a provider error and shown as the generation failure reason, with a Retry button.

#### Scenario: Endpoint redirects
- **WHEN** the configured endpoint answers a generation request with a 301 or 302 to another host
- **THEN** no request is sent to the other host, and the post shows "The AI provider returned an error (301)." (or 302) with a Retry button

### Requirement: AI requests use the outbound rules
Requests to the AI provider SHALL follow the `outbound-requests` rules. An `OpenAI compatible` endpoint on a non-public address SHALL only be reachable when it is allowlisted in `FETCH_ALLOWED_HOSTS`. Otherwise generation SHALL fail with a message that names the variable.

#### Scenario: Private endpoint not allowlisted
- **WHEN** the endpoint is `http://ollama:11434/v1`, `ollama` resolves to a private address, and `FETCH_ALLOWED_HOSTS` is empty
- **THEN** no request is sent, and the share list entry fails with "The AI endpoint's address is not allowed. Add it to FETCH_ALLOWED_HOSTS to use a local server."

#### Scenario: Endpoint pointing at internal services
- **WHEN** a user sets the endpoint to `http://10.0.0.5:6379/v1`
- **THEN** no request is sent

### Requirement: API keys are stored encrypted
A saved API key SHALL be stored encrypted with the installation's application key. The stored value SHALL NOT contain the plain key. The key SHALL be decrypted only when it is used for a request.

#### Scenario: Database copy
- **WHEN** a user saves the key `sk-secret-123` and the `settings` table is read directly
- **THEN** no stored value contains `sk-secret-123`

#### Scenario: Use
- **WHEN** a post is added to the share list of a user with a saved key
- **THEN** the request to the AI provider carries the plain key

### Requirement: Existing keys are encrypted on upgrade
Upgrading SHALL encrypt keys that are stored in plain text. Keys that are already encrypted SHALL be left as they are.

#### Scenario: Upgrade
- **WHEN** an installation with a plain-text key is upgraded and the migrations run
- **THEN** the stored value is encrypted and generation still works with the same key

#### Scenario: Second run
- **WHEN** the migration runs again
- **THEN** the stored value is unchanged and still decrypts to the same key

### Requirement: Unreadable keys are reported
When a saved key can't be decrypted, the AI menu SHALL show "Your saved API key can't be read any more. Enter it again." Generation SHALL fail with a message pointing to Settings → AI. The log SHALL record the failure without the stored value.

#### Scenario: Application key replaced
- **WHEN** `APP_KEY` is replaced without `APP_PREVIOUS_KEYS` and a user opens the AI menu
- **THEN** the menu shows the unreadable-key message

#### Scenario: Generation with an unreadable key
- **WHEN** the key can't be decrypted and a post is added to the share list
- **THEN** the entry fails with "Your saved API key can't be read any more. Enter it again in Settings → AI." and no request is sent

#### Scenario: Entering the key again
- **WHEN** the user enters a new key and saves
- **THEN** the message disappears and generation works

### Requirement: Keys can be re-encrypted after rotating the application key
With the old application key in `APP_PREVIOUS_KEYS`, saved keys SHALL still decrypt. `php artisan rss:reencrypt-secrets` SHALL re-encrypt all saved keys with the current application key, and report how many it re-encrypted and which user IDs it couldn't read.

#### Scenario: Rotation
- **WHEN** `APP_KEY` is replaced, the old key is set in `APP_PREVIOUS_KEYS`, `rss:reencrypt-secrets` runs, and `APP_PREVIOUS_KEYS` is then removed
- **THEN** all saved keys still decrypt and generation works

### Requirement: The AI provider form is a section of its own
The AI menu SHALL present the MCP block and the AI provider form as two separate sections. The provider form SHALL begin with the headline "Set up AI provider", placed directly above the sentence that says the provider, model and API key write the share list texts and the digest summary, in the same heading style as the MCP block's headline, and SHALL be set off from the MCP block by a visible divider.

#### Scenario: Two headlines
- **WHEN** a user opens the AI menu
- **THEN** "Connect an AI assistant - MCP" heads the MCP block and "Set up AI provider" heads the provider form, with a divider between them

#### Scenario: MCP switched off by the operator
- **WHEN** the operator has turned MCP off and a user opens the AI menu
- **THEN** only the "Set up AI provider" section is shown, without a divider above it
