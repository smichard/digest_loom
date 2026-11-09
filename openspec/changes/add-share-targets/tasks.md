# Tasks

## 1. Networks and settings

- [ ] 1.1 Add the `App\Share\Network` enum (Bluesky, LinkedIn, Mastodon, Threads) with `label()`, `promptKey()` and `defaultPrompt()`, and the three new default prompts next to `DEFAULT_AI_SYSTEM_PROMPT` (design §1). Verify with unit tests for the case order, that LinkedIn's `promptKey()` is `ai_system_prompt`, and that each new default states its character limit
- [ ] 1.2 Add `AppSettings::shareNetworks()`, `mastodonInstance()` and `aiSystemPrompt(Network)`, replacing `aiSystemPrompt()` and updating its callers (design §2). Verify with `AppSettingsTest` cases: the LinkedIn-only default, unknown stored values ignored, a saved pre-change custom prompt returned for LinkedIn, and the defaults for the other networks
- [ ] 1.3 Extend `SettingsController::updateAi` with `networks`, `mastodon_instance` and `system_prompts`, including the Mastodon address normalization and the rule that prompts not sent are kept (design §2). Verify with `SettingsControllerTest` cases for the `share-targets` scenarios "Save a selection", "Nothing selected", "Unknown network", "Valid address", "Missing address", "Address with a path" and "Selection is per user", and the `ai-provider` scenario "Back to default"
- [ ] 1.4 Add `networks` (all, with labels), `share_networks`, `mastodon_instance`, `system_prompts` and `default_system_prompts` to the Social Media props in `SettingsController::show`. Verify with an Inertia prop test, including the "Default selection" and "Existing custom prompt" scenarios

## 2. Share text storage

- [ ] 2.1 Add the `share_texts` migration, which moves `text`/`status`/`error` from `shared_posts` into `linkedin` rows and drops the columns, with a `down()` that restores them (design §3). Verify the "Upgrade" scenario with a test that seeds old-shape rows (ready, edited and failed), migrates, and checks the LinkedIn texts. Also check that `migrate:rollback` then `migrate` round-trips on a scratch SQLite database with foreign keys on
- [ ] 2.2 Add the `ShareText` model (status constants, `sharedPost()`) and `SharedPost::texts()`, and remove `text`/`status`/`error` from `SharedPost`. Verify that `vendor/bin/phpstan --memory-limit=1G` passes and that removing an entry deletes its texts

## 3. Generation and share API

- [ ] 3.1 Change `ShareTextGenerator::generate` to take a `Network` and use its prompt, and change `GenerateShareTextJob` to work on a `share_texts` ID (design §4). Verify that `ShareTextGeneratorTest` and `ApiKeyEndpointBindingTest` pass when adapted to pass `Network::LinkedIn`, plus a test that a Threads text carries the Threads prompt (the "Network instructions" scenario)
- [ ] 3.2 Change `SharePostController::store` to create one text per selected network with one generation each, and failed texts once the limit is reached. Verify with `SharePostControllerTest` cases for the `share-list` scenarios "Text appears", "Only selected networks", "No second generation", "Limit reached part way" and "Provider not set up"
- [ ] 3.3 Change `retry` to take `network`, generate a missing text, and refuse unselected networks and non-failed texts, and change `update` to take `network` (design §4, §5). Verify the "Retry after fixing the key", "One network fails", "Retry is refused for a generated text", "Generate", "Generate for a network that isn't selected" and "Edit and reload" scenarios
- [ ] 3.4 Return `networks`, `mastodon_instance` and each post's `texts` from `index` (design §5). Verify with an Inertia prop test that texts of deselected networks are included and that no `id` or `user_id` leaks

## 4. Social Media menu

- [ ] 4.1 Add the network checkboxes at the top of the Social Media menu, the Mastodon field shown while Mastodon is ticked, the instruction tabs over the selected networks with "Use default" per tab, the field errors, and the new intro line (design §6). Verify with `npm run build`, and with a browser check of the "Field appears" and "One tab per selected network" scenarios and of saving and reloading

## 5. Share list

- [ ] 5.1 Replace `resources/js/linkedin.js` with `resources/js/shareTargets.js` (`shareUrl(network, text, mastodonInstance)`) and move its tests to `tests/js/shareTargets.test.js`. Verify with `npm test`: the unchanged LinkedIn URL, Threads, Bluesky, and a Mastodon instance with a port, each with encoded line breaks, `&` and `#`
- [ ] 5.2 Rework `Share.vue`: a tablist per entry over the selected networks, per-network text boxes, status, `Retry` and `Generate`, polling while any text is pending, a `Share on <network>` button per selected network, and the new left-pane copy (design §6). Verify with `npm test`, `npm run build`, and a browser check of the `share-targets` scenarios "Share on Bluesky", "Share on Mastodon", "Edited text is shared", "Only selected networks" and "Text not ready", and the `share-list` scenarios "One tab per selected network", "Deselected network", "In progress" and "Network added later"

## 6. Documentation and checks

- [ ] 6.1 Update README's share list section: the networks, the Mastodon instance setting, the instructions per network, and that each selected network costs one AI generation per post. Verify that the text matches the menu labels
- [ ] 6.2 Browser check on a scratch server (see the `local-browser-testing` memory) with an OpenAI-compatible fake or real provider. Select all four networks, add a starred post, and verify four texts appear in their tabs. Then click each share button and verify the opened URLs and the clipboard
- [ ] 6.3 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate add-share-targets --strict`, and verify all pass

## Workflow follow-up

- Independent of the six roadmap changes. `add-email-digest` task 4.1 and `add-paddle-billing` task 6.1 touch `ShareTextGenerator` and `SharePostController`, so whichever is applied second adapts to the per-network texts.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review. Then verify the new `share-targets` main spec, that `share-list` no longer has "Text can be handed to LinkedIn", and that `ai-provider` has the tabbed instructions.
