# Design

## Context

- **Share text storage:** each `shared_posts` row holds a single `text`, `status` (`pending`, `ready`, `failed`) and `error`. `SharePostController` adds, edits, retries and removes entries keyed by URL. `GenerateShareTextJob` takes the `shared_posts` ID and writes the text only while the row is pending.
- **Generation:** `ShareTextGenerator::generate(SharedPost)` reads the provider, model, key and `aiSystemPrompt()` from `AppSettings` and sends one request through `SafeHttp`. `Quota::useGeneration()` is called once per add and once per retry.
- **Settings:** per-user key/value rows in `settings`, read through `AppSettings`. The Social Media menu (`section === 'ai'` in `Settings.vue`) saves through `PUT /settings/ai` (`SettingsController::updateAi`). A prompt equal to the default isn't saved (`customPrompt()`).
- **Hand-off:** `resources/js/linkedin.js` builds LinkedIn's composer URL. `Share.vue` copies the text to the clipboard and calls `window.open`. Both are covered by `tests/js/linkedin.test.js`.
- **Composer URLs** (checked 2026-11-09):
  - Threads: `https://www.threads.com/intent/post?text=` (Meta's Web Intents docs).
  - Bluesky: `https://bsky.app/intent/compose?text=` (Bluesky's "Action Intent Links" docs).
  - Mastodon: `https://<instance>/share?text=` (the web interface's share page).

## Goals / Non-Goals

**Goals:**
- One list of networks shared by the backend and frontend, so adding a fifth network means one entry on each side.
- Existing users see no change until they change the selection, including a saved custom prompt.
- Each network's text has its own state, so one failure never blocks the other texts.

**Non-Goals:**
- Posting through the networks' APIs (OAuth, tokens). The hand-off stays copy and open.
- Character counters or enforcing length limits. The default prompts ask for the limit, and the composer shows when a text is too long.
- X, Facebook and other networks.
- Generating several networks' texts in one AI request.

## Decisions

### 1. A `Network` enum as the single list
`App\Share\Network` is a string-backed enum with the cases `Bluesky`, `LinkedIn`, `Mastodon` and `Threads`, declared in alphabetical order. It provides:
- `label()`: the display name.
- `promptKey()`: `ai_system_prompt` for LinkedIn, so existing custom prompts keep working, and `ai_system_prompt_<value>` for the others.
- `defaultPrompt()`: the network's default instructions.

`Network::cases()` order is the display order everywhere. The frontend receives the list from the controller as `[{value, label}]`, so the order isn't duplicated in Vue.

The default prompts live as constants next to the existing `DEFAULT_AI_SYSTEM_PROMPT`, which stays the LinkedIn default. The three new prompts reuse its content, tone and output rules. Only the parts below change:

| Network | Structure and length |
|---|---|
| Bluesky | at most 300 characters including the URL, one or two sentences, at most two hashtags, at most one emoji |
| Mastodon | at most 500 characters including the URL, at most three hashtags in CamelCase |
| Threads | at most 500 characters including the URL, at most one topic tag |

- *Alternative: one prompt with a placeholder for the network.* Rejected. Users want to tune each network's voice separately, which the request asks for.

### 2. Settings keys
- `share_networks`: the selected values, comma separated in enum order. If it is missing, LinkedIn alone is selected. `AppSettings::shareNetworks()` returns `Network[]`, ignores unknown values, and falls back to LinkedIn when nothing valid remains.
- `mastodon_instance`: the normalized origin, such as `https://mastodon.social`.
- `aiSystemPrompt(Network)` replaces `aiSystemPrompt()`. It returns the saved prompt for `promptKey()`, or `defaultPrompt()` when none is saved.

`updateAi` accepts these fields:
- `networks`: a required non-empty array of enum values, with duplicates removed.
- `mastodon_instance`: required if `mastodon` is in `networks`.
- `system_prompts`: an object keyed by network. Each value is a nullable string of up to 10000 characters.

A network that is absent from `system_prompts` keeps its saved prompt. That way the form can send only the selected tabs, and a deselected network's prompt survives. `customPrompt()` compares against the network's own default.

The Mastodon address is checked in this order:
1. Trim it and remove one trailing slash.
2. Check it against `^https://[a-z0-9.-]+(:[0-9]{1,5})?$`, case-insensitively.
3. Run `parse_url` and confirm it yields only a scheme, host and optional port.
4. Lower-case the host.

The server never fetches this URL. Only the reader's browser opens it, so `SafeHttp` doesn't apply. The `https://` requirement also rules out `javascript:` and other schemes in the opened URL.

### 3. A `share_texts` table
A new `share_texts` table has these columns:
- `id`
- `shared_post_id`: a foreign key with cascade on delete
- `network`: string(20)
- `text`: text, nullable
- `status`: string(20)
- `error`: string(500), nullable
- timestamps

`(shared_post_id, network)` is unique. The `ShareText` model takes over the `PENDING`/`READY`/`FAILED` constants, and `SharedPost` gets a `texts()` HasMany relation.

The migration runs in a transaction:
1. Insert one `linkedin` row per `shared_posts` row, copying `text`, `status` and `error`.
2. Drop those three columns from `shared_posts`.

`down()` adds the columns back and copies the LinkedIn rows into them. The entry's other texts are lost on rollback, which the Migration Plan notes. SQLite drops plain columns natively (no index or foreign key on them), so `shared_posts` isn't rebuilt and the foreign keys from `share_texts` stay valid.

- *Alternative: JSON columns per network on `shared_posts`.* Rejected. Each text needs its own status and error, the job must update one text atomically, and "only while pending" is a plain `WHERE` clause on a row.

### 4. Generation per text
`SharePostController::store` creates the entry. Then, for each selected network in enum order:
1. Call `Quota::useGeneration()`.
2. On success, create a `pending` text and dispatch `GenerateShareTextJob($shareText->id)`.
3. On `QuotaExceeded`, create a `failed` text with the message.

If the limit is reached part way, the later networks fail with the limit message while the earlier ones generate (scenario "Limit reached part way").

The job and the generator change as follows:
- `GenerateShareTextJob` takes a `share_texts` ID and loads the pending row with `sharedPost.user`. Its one-try and timeout behaviour is unchanged.
- `ShareTextGenerator::generate(SharedPost $post, Network $network)` passes `aiSystemPrompt($network)`.

`retry` takes `url` and `network`. It is refused when:
- the network isn't selected (scenario "Generate for a network that isn't selected"), or
- the text exists and isn't `failed`.

Otherwise it uses one generation and sets the text to pending, creating it if it's missing. It then dispatches the job. The `Generate` and `Retry` buttons both call this route.

### 5. API shape
`GET /share` (Inertia props) adds:
- `networks`: the selected networks as `[{value, label}]`
- `mastodon_instance`

Each post carries `texts`, an object keyed by network value with `{text, status, error}`. It holds all of the entry's texts, including those of deselected networks, because the view shows only the selected ones. `PUT /share` takes `{url, network, text}` and requires that network's text to be `ready`.

### 6. Frontend
- **Composer URLs:** `resources/js/linkedin.js` becomes `resources/js/shareTargets.js` with `shareUrl(network, text, mastodonInstance)`, which returns the composer URL for each network. Its tests move to `tests/js/shareTargets.test.js`. The existing LinkedIn assertion stays as is, and one case per network is added.
- **Share list (`Share.vue`):**
  - Each entry has a `role="tablist"` with one tab button per selected network. The open tab is local state per entry, starting with the first selected network.
  - Local edit state is keyed by `url` and `network`.
  - The page polls while any text is pending.
  - Below the tabs, one `Share on <label>` button per selected network shares its network's current text: it saves that text, copies it, opens the composer and shows the status.
- **Social Media menu (`Settings.vue`):**
  - The checkboxes come first, then the Mastodon field (shown while Mastodon is ticked), then the provider fields.
  - The `Instructions` section becomes a tablist over the selected networks, with "Use default" per tab.
  - Errors for `networks`, `mastodon_instance` and `system_prompts.<network>` appear next to their fields.
  - The intro line changes to "Used to write a post for each selected network in the share list."

## Risks / Trade-offs

- **[Trade-off]** With four networks selected, one post costs four generations and four provider requests. → The per-day limit already applies to each text, and the share view shows what is left. README explains the cost.
- **[Risk]** A text may exceed a network's limit, especially Bluesky's 300 graphemes. → The prompt states the limit, the text is editable, and the composer refuses to post an overlong text, so nothing broken is published.
- **[Risk]** The networks may change their composer URLs. Threads moved from threads.net to threads.com. → The URLs live in one JS module with tests. The clipboard copy keeps sharing usable if prefilling stops working.
- **[Risk]** Some Mastodon-compatible servers (GoToSocial, Akkoma) may not serve `/share`. → The text is on the clipboard either way. README names Mastodon proper as supported.
- **[Trade-off]** A rollback keeps only the LinkedIn texts. → Noted in the Migration Plan. The other texts can be generated again.

## Migration Plan

1. Deploy runs the `share_texts` migration. Existing entries keep their text as LinkedIn.
2. Users who never touch the network checkboxes keep LinkedIn only, with their saved prompt.
3. Rollback: `migrate:rollback` restores the columns from the LinkedIn texts and loses the other networks' texts. The new settings keys stay but are ignored by older code.
