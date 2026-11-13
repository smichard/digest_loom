# Spec Delta

## MODIFIED Requirements

### Requirement: Post text is generated once by AI
When `Generate texts when a post is added` is on, adding a post SHALL start generating one text in the background for each network selected at that moment, with the configured AI provider and that network's instructions. When it is off, adding a post SHALL generate nothing. Each text SHALL be a separate request counting as one AI generation. The request SHALL include the post's title, feed name, description and URL. A successful text SHALL be stored and SHALL NOT be generated again. While a text is being generated its tab SHALL show that, and SHALL show the text once ready without a manual reload.

#### Scenario: Text appears
- **WHEN** LinkedIn and Bluesky are selected, the toggle is on, a post is added and the AI provider returns texts
- **THEN** the share view shows the LinkedIn text in the LinkedIn tab and the Bluesky text in the Bluesky tab

#### Scenario: Only selected networks
- **WHEN** only LinkedIn and Threads are selected, the toggle is on and a post is added
- **THEN** two requests are sent to the AI provider, one with the LinkedIn instructions and one with the Threads instructions, two generations are counted, and no Bluesky or Mastodon text is generated

#### Scenario: Toggle off
- **WHEN** the toggle is off, LinkedIn and Bluesky are selected and a post is added
- **THEN** the entry is added, no request is sent to the AI provider, no generation is counted, and both tabs show an empty text box with `Generate for LinkedIn` and `Generate for Bluesky`

#### Scenario: No second generation
- **WHEN** a post already has a generated text for a network and the share view is opened again or the post is added again
- **THEN** no new request is sent to the AI provider for that network and the text is unchanged

#### Scenario: In progress
- **WHEN** the share view is open while a post's Threads text is still being generated
- **THEN** the Threads tab shows that the text is being generated and its text box is filled once generation finishes

#### Scenario: Limit reached part way
- **WHEN** a user has one generation left today, three networks are selected, the toggle is on and a post is added
- **THEN** the first network's text is generated, and the other two tabs show the limit message with `Retry`

### Requirement: Texts for networks selected later are generated on request
When a text is missing, because the network was selected after the entry was added or because the toggle was off when it was added, the entry's tab for that network SHALL show an empty disabled text box and its button below SHALL read `Generate for <network>`. Selecting a network SHALL NOT start any generation by itself. Clicking the button SHALL start generating that network's text and count as one generation, independently of the entry's other networks; while it runs the button SHALL be disabled, and once the text is ready it SHALL read `Share on <network>`.

#### Scenario: Network added later
- **WHEN** an entry was added with only LinkedIn selected, the reader then selects Bluesky and opens `/share`
- **THEN** the entry's Bluesky tab shows an empty text box, its button reads `Generate for Bluesky`, and no request has been sent to the AI provider

#### Scenario: Generate
- **WHEN** the reader clicks `Generate for Bluesky`
- **THEN** the tab shows that the text is being generated, then shows the Bluesky text and the button reads `Share on Bluesky`

#### Scenario: Networks are independent
- **WHEN** the toggle was off when a post was added and the reader generates the LinkedIn text
- **THEN** one request is sent and the Bluesky, Mastodon and Threads texts remain missing with their `Generate for` buttons

#### Scenario: Generate for a network that isn't selected
- **WHEN** a generate request names a network that the user hasn't selected
- **THEN** it is rejected and no request is sent to the AI provider
