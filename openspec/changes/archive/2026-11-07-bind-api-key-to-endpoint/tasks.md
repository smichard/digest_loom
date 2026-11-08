# Tasks

## 1. Bind the key to its endpoint

- [x] 1.1 Add `AppSettings::effectiveEndpoint(string $provider, ?string $endpoint): string` (design decision 1). It returns `AI_ENDPOINTS[$provider]` for the fixed providers and the endpoint with `rtrim('/')` otherwise. Use it in `aiEndpoint()`.

  Verify: `tests/Feature/AppSettingsTest.php` covers the helper for a fixed provider (an entered endpoint is ignored) and for `openai_compatible` (trailing slash removed). The existing `aiEndpoint()` cases still pass.
- [x] 1.2 In `SettingsController::updateAi()`, read the current effective endpoint before saving, compute the new one with the helper, and set `ai_api_key` to `null` when they differ and `api_key` is empty (decision 1).

  Verify: new cases in `SettingsControllerTest`:
  - Key saved for `openai`, save as `openai_compatible` with `https://evil.example/v1` and an empty key: the key is gone.
  - Key saved for `openai_compatible` at `http://ollama:11434/v1`, save with `http://other:11434/v1` and an empty key: the key is gone.
  - Key saved for `openai`, save as `anthropic` with a new key: the new key is saved.
  - Key saved for `openai`, save as `openai_compatible` with `https://api.openai.com/v1/` and an empty key: the key is unchanged.
  - Key saved, only the model changes: the key is unchanged. The existing `test_empty_api_key_keeps_the_saved_key_and_forget_removes_it` still passes.
- [x] 1.3 End-to-end check of the original attack path.

  Verify: a feature test saves a key for `openai`, switches to `openai_compatible` with `https://evil.example/v1` and an empty key, adds a post to the share list with `Http::fake()`, and asserts with `Http::assertSent()` that the request to `https://evil.example/v1` has no `Authorization` and no `x-api-key` header. (`generate()` still sends the request, because an `OpenAI compatible` endpoint may run without a key. Only public article data goes out.)

## 2. No redirects to AI providers

- [x] 2.1 Add `->withoutRedirecting()` in `ShareTextGenerator::request()` (decision 2).

  Verify: `ShareTextGeneratorTest` fakes a `301` with a `Location` to another host for both the OpenAI and the Anthropic request shape. It asserts that a `ShareTextException` with "The AI provider returned an error (301)." is thrown and that only one request was recorded.

## 3. Settings UI

- [x] 3.1 In `Settings.vue`, add the computed values `savedEffectiveEndpoint` and `formEffectiveEndpoint` and show the note below the key field under the conditions in decision 3.
- [x] 3.2 After a successful save, update the key state shown in the menu the same way the existing "Remove saved key" path does, so the removal is visible without a manual reload.

  Verify: `npm run build` and `npm test` pass. In a browser at a scratch port, with a key saved for `OpenAI`:
  - Selecting `Anthropic` shows the note. Selecting `OpenAI` again hides it.
  - Selecting `OpenAI compatible` and entering `https://api.openai.com/v1` shows no note.
  - Selecting `OpenAI compatible` with another URL and saving shows "No key saved." straight away.
  - Changing only the model and saving keeps "Key saved."

## 4. Documentation

- [x] 4.1 In the README, Settings → Social Media → API key: add that changing the provider or endpoint removes the saved key unless a new one is entered in the same save, and that requests to the provider don't follow redirects.
- [x] 4.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
