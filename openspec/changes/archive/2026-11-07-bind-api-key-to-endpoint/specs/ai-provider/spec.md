# Spec Delta

## Purpose

Keeps the saved API key from being sent anywhere other than the endpoint it was entered for, while provider, endpoint and key stay configurable from the settings page.

## ADDED Requirements

### Requirement: The API key is bound to its endpoint
The effective endpoint SHALL be the fixed URL for `OpenAI`, `Anthropic` and `OpenRouter`, and the entered endpoint without a trailing slash for `OpenAI compatible`. When a save of the Social Media menu changes the effective endpoint and carries no new API key, the saved key SHALL be removed. When the save carries a new key, the new key SHALL be saved. When the effective endpoint does not change, the saved key SHALL be kept as before.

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
When a key is saved, the key field is empty, "Remove saved key" is not ticked and the provider or endpoint in the form gives a different effective endpoint than the saved one, the Social Media menu SHALL show a note that saving removes the saved key unless a new one is entered. After saving, the menu SHALL show whether a key is still saved.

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
