# Design

## Context

- **Saving:** `SettingsController::updateAi()` validates the request and writes `ai_provider`, `ai_model` and `ai_system_prompt`. It writes `ai_endpoint` only for `openai_compatible`. An empty `api_key` keeps the saved key, and `forget_api_key` removes it.
- **Effective endpoint:** `AppSettings::aiEndpoint()` returns `AI_ENDPOINTS[provider]` for the fixed providers and the saved `ai_endpoint` for `openai_compatible`. A stale `ai_endpoint` can stay in the table after switching to a fixed provider, but it is not used.
- **Sending:** `ShareTextGenerator::generate()` reads the provider, endpoint, model and key from `AppSettings`. `openAi()` adds the key with `withToken()` and `anthropic()` adds it as `x-api-key`. `request()` builds the shared `PendingRequest`. Laravel's HTTP client follows redirects by default (Guzzle `allow_redirects`). Guzzle drops `Authorization` on a redirect to another host, but it forwards custom headers such as `x-api-key`.
- **UI:** `Settings.vue` receives `ai.provider`, `ai.endpoint` (the saved endpoint), `ai.fixed_endpoints` and `ai.has_api_key`. The key field always starts empty.

## Goals / Non-Goals

**Goals:**
- A saved key is only ever sent to the effective endpoint it was saved for.
- Key, provider and endpoint stay configurable from the web UI.
- No change for a reader who only edits the model or the instructions.

**Non-Goals:**
- Authentication or authorization.
- Encryption at rest, or keys from environment variables.
- Stopping someone with site access from removing or replacing the key.

## Decisions

### 1. Remove the key when the effective endpoint changes, in the controller

In `updateAi()`, compute two values:

- The current effective endpoint: `$this->settings->aiEndpoint()`, read before saving.
- The new effective endpoint: `AppSettings::AI_ENDPOINTS[$data['provider']] ?? rtrim($data['endpoint'], '/')`.

If they differ and `api_key` is empty, set `$values['ai_api_key'] = null`. A new key in the same request wins as before.

The comparison is on the effective endpoint, not the provider, because the endpoint decides where the key goes. Switching from `OpenAI` to `OpenAI compatible` with `https://api.openai.com/v1` keeps the key. Switching between any two different URLs drops it, including `OpenAI` to `Anthropic`, where the old key would be useless anyway. The comparison is an exact string match after `rtrim('/')`. Equivalent URLs written differently (e.g. upper case host) count as a change. That is the cautious side: at worst the key has to be entered again.

Add a small helper to `AppSettings`, e.g. `public static function effectiveEndpoint(string $provider, ?string $endpoint): string`, and use it in both `aiEndpoint()` and the controller so the two can't drift apart.

**Rejected alternative: store the endpoint next to the key** (`ai_api_key_endpoint`) and check it in `ShareTextGenerator` before every request. It would also cover keys written outside the controller, but settings are only written through `updateAi()`. It would need a data step for keys that are already saved, and it adds a second place that decides about the key. The controller check alone closes the hole with less code.

**Rejected alternative: never send the saved key to `openai_compatible`.** Self-hosted endpoints behind a gateway (vLLM, LiteLLM) often need a key, so this would remove a working use case.

### 2. Don't follow redirects to AI providers

`ShareTextGenerator::request()` adds `->withoutRedirecting()`. A 3xx response is then not `successful()` and goes through the existing error path. The `default` arm of the `match` in `send()` already produces "The AI provider returned an error (301)." No new message is needed.

None of the fixed endpoints redirect for the API paths used (`/chat/completions`, `/messages`). For a self-hosted endpoint, a redirect usually means a wrong base URL (e.g. `http` to `https`), and the error tells the reader to fix it.

### 3. Warn in the UI before saving

In `Settings.vue`, compute:

- `savedEffectiveEndpoint`: `ai.fixed_endpoints[ai.provider] || ai.endpoint`, normalized with a trailing slash trim.
- `formEffectiveEndpoint`: `fixedEndpoint || aiForm.endpoint`, normalized the same way.

When `ai.has_api_key` is true, the key field is empty, "Remove saved key" is not ticked and the two values differ, show a note below the key field: "Changing the provider or endpoint removes the saved key. Enter the key again to keep using one." Use the existing hint text style, not the error style. The server stays the authority. The note only explains what will happen.

After a successful save, the menu must show the real key state. Check how the existing `forget_api_key` path updates `ai.has_api_key` today and use the same mechanism (local state update or an Inertia reload) for the new removal case.

## Risks / Trade-offs

- **Key removal as an annoyance:** anyone with site access can now wipe the key by changing the endpoint and saving. They could already do that with "Remove saved key", so nothing new is exposed. The upside is that the key no longer leaves for an unknown host.
- **Spending the key:** anyone with site access can still generate posts with the saved key against its original endpoint. Only a login in front of the site prevents that. The README already says so.
- **Redirecting self-hosted endpoints:** a setup that relied on a redirect stops working and shows the 3xx error. The fix is to enter the final URL.
