# Proposal

## Why

The share list only writes LinkedIn posts and hands them only to LinkedIn. Readers who also post on Threads, Bluesky or Mastodon have to rewrite each text by hand. Those networks have much tighter length limits (Bluesky 300 characters, Threads and most Mastodon instances 500), so a LinkedIn text doesn't fit. All three offer a composer URL that takes prefilled text, so the existing copy-and-open procedure works for them too.

## What Changes

- **Network selection:** the Social Media menu gets checkboxes at the top for the networks the reader shares to, in alphabetical order: Bluesky, LinkedIn, Mastodon, Threads.
  - LinkedIn is selected by default, so existing users see no difference until they change the selection.
  - At least one network must stay selected.
- **Mastodon instance:** when Mastodon is selected, a field asks for the instance address, such as `https://mastodon.social`. Only the scheme, host and optional port are accepted. The code adds the share path itself.
- **Instructions per network:** the single `Instructions` text box becomes one tab per selected network. Each tab has its own default prompt, which is written for that network's length and style, and its own "Use default". The LinkedIn tab keeps the current default and any saved custom prompt.
- **One text per network:** adding a post generates one text for each selected network. Each text is a separate AI request and counts as one AI generation.
  - Texts are only generated for networks that are selected when the post is added.
  - Selecting a network later doesn't generate texts for existing entries automatically. Their tab for that network offers a `Generate` button instead.
  - Deselecting a network hides its tab and button but keeps its texts. Selecting it again shows them again.
- **Share list:** each entry shows its texts in tabs, one per selected network. Each tab has its own text box, status and `Retry`. Below them, a `Share on <network>` button for each selected network copies that network's text and opens that network's composer. This replaces the single `Share on LinkedIn` button and text box.
- **Data:** share texts move from the share list entry into a table with one row per entry and network. Existing texts become the entry's LinkedIn text.

## Capabilities

### New Capabilities
- `share-targets`: which networks a reader shares to, the Mastodon instance, and handing a text to each network's composer.

### Modified Capabilities
- `share-list`: the share view shows one text per selected network in tabs. Generation, retry and editing work per network, and the single LinkedIn hand-off moves to `share-targets`.
- `ai-provider`: the instructions become one prompt per network, each shown in its own tab with its own default.

## Impact

- **Code:**
  - Settings: `AppSettings` (selected networks, Mastodon instance, one prompt per network), `SettingsController::show`/`updateAi`, the Social Media menu in `Settings.vue`.
  - Share list: `SharePostController`, `GenerateShareTextJob`, `ShareTextGenerator`, a new `ShareText` model, `Share.vue`, and `resources/js/linkedin.js`, which becomes a module with one composer URL builder per network.
- **Database:** a new `share_texts` table. A migration moves the existing `text`, `status` and `error` of `shared_posts` into it as LinkedIn rows, then drops those columns.
- **API:** `PUT /share` and `POST /share/retry` take a `network`. `POST /share/retry` also generates a missing text. `GET /share` returns each entry's texts per network.
- **Cost:** with several networks selected, adding one post uses several AI generations. The share view already shows the remaining generations when a limit is set.
- **Other changes:**
  - `add-email-digest` (task 4.1) extracts the provider request code from `ShareTextGenerator`.
  - `add-paddle-billing` (task 6.1) gates `SharePostController::store` and `retry` by the `ai` feature.

  Neither change modifies the `share-list` or `ai-provider` specs, so the order of archiving doesn't matter. The change applied second adapts its code to the first.
