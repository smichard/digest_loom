# Proposal

## Why

The settings page has no login. Today anyone who can reach the site can take the saved API key without ever seeing it:

1. Open Settings → Social Media.
2. Switch the provider to `OpenAI compatible` and enter an endpoint they control.
3. Leave the API key field empty, which keeps the saved key.
4. Add a post to the share list, or retry a failed one.

`ShareTextGenerator::openAi()` then sends the saved key as a bearer token to that endpoint. The write-only key field doesn't help here, because the key never needs to reach the browser to leak.

The key must stay configurable from the web UI, so locking it into environment variables is not an option.

## What Changes

- **Key bound to its endpoint:** when a save changes the effective endpoint, the saved key is removed unless the same request brings a new key. The effective endpoint is the fixed URL for `OpenAI`, `Anthropic` and `OpenRouter`, and the entered URL for `OpenAI compatible`. A key entered for one endpoint is therefore never sent to another one.
- **Settings UI hint:** when a key is saved and the reader changes the provider or endpoint so that the effective endpoint differs, the Social Media menu warns that saving will remove the saved key unless a new one is entered. After saving, the menu shows "No key saved."
- **No redirects to AI providers:** requests to the AI provider no longer follow HTTP redirects, so an endpoint can't forward the `x-api-key` or `Authorization` header to another host. A redirect response is reported as a provider error.
- **README:** the Settings section states that changing the provider or endpoint removes the saved key.

## Capabilities

### Modified Capabilities
- `ai-provider`: the saved API key is bound to the effective endpoint it was saved for, and provider requests don't follow redirects.

## Out of Scope

- Authentication for the settings page. Anyone who can reach the site can still generate posts with the saved key against its original endpoint, replace the key, or remove it. The reverse proxy remains the place to add a login.
- Encrypting the key at rest. `APP_KEY` is generated at image build time, so it is the same for every pull of an image and changes with every build (see `add-linkedin-share-list` design).
- Reading the key from an environment variable.

## Impact

- **Backend:** `SettingsController::updateAi()` compares the current and the new effective endpoint. `ShareTextGenerator::request()` disables redirects.
- **Frontend:** `Settings.vue` shows the warning and refreshes the key state after saving.
- **Tests:** new cases in `SettingsControllerTest` and `ShareTextGeneratorTest`. Existing tests keep passing.
- **Existing installations:** no migration. A saved key stays valid as long as the provider and endpoint are not changed.
- **No new dependencies.**
