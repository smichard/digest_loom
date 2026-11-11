# Spec Delta

## MODIFIED Requirements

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

