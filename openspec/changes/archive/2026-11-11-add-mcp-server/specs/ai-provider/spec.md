# Spec Delta

## MODIFIED Requirements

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

### Requirement: AI settings are saved on the server
Saving the Social Media menu SHALL store the selected networks, the Mastodon instance and each network's instructions, and saving the AI menu SHALL store the provider, endpoint, model and key, in the application's persistent storage, so they apply on every device and survive a container restart. Invalid input SHALL be rejected with an error next to the field and nothing saved.

#### Scenario: Restart
- **WHEN** AI settings are saved and the container is recreated with the same storage volume
- **THEN** the Social Media menu shows the same networks, Mastodon instance and instructions, and the AI menu shows the same provider, endpoint, model and that a key is saved

#### Scenario: Unknown provider
- **WHEN** a save request names a provider other than the four offered
- **THEN** it is rejected and the saved settings are unchanged

#### Scenario: Saved values survive the move
- **WHEN** a user saved a provider, model, key and networks before the AI menu existed, and the application is updated
- **THEN** the AI menu shows that provider and model with "key saved", the Social Media menu shows those networks and instructions, and nothing is entered again

#### Scenario: Saving one menu keeps the other's values
- **WHEN** a user saves the AI menu with a new model
- **THEN** the selected networks, the Mastodon instance and the instructions are unchanged, and the reverse holds when the Social Media menu is saved

