# Design

## Context

- **Settings:** after `add-per-user-data`, `settings` has (`user_id`, `key`) as primary key and a `text` `value`. `AppSettings` is constructed for a user, and `saved()` and `save()` read and write raw strings. `aiApiKey()` returns `(string) $this->saved('ai_api_key')`, and `hasAiApiKey()` checks it for emptiness.
- **Writing:** `SettingsController::updateAi()` writes `ai_api_key` through `AppSettings::save()`. After `bind-api-key-to-endpoint`, it also sets it to `null` when the effective endpoint changes.
- **Using:** `ShareTextGenerator::generate()` reads `aiApiKey()` and throws `ShareTextException('Set up an AI provider…')` when it is empty for a hosted provider.
- **APP_KEY:** after `add-authentication`, it comes from the environment, or from `/app/storage/app.key`, which `run.sh` creates on first start. Laravel supports `APP_PREVIOUS_KEYS` for decryption (`config('app.previous_keys')`, already in `config/app.php`).

## Goals / Non-Goals

**Goals:**
- A copy of the database alone doesn't reveal any API key.
- Existing installations get their keys encrypted on upgrade without user action.
- Losing or rotating `APP_KEY` degrades to "enter your key again", never to errors or a leaked value.

**Non-Goals:**
- Protection against someone with access to the running container or to both the volume and the key. That is not reachable with application-level encryption.
- External key management.

## Decisions

### 1. Encrypt only `ai_api_key`, inside `AppSettings`

`AppSettings` keeps a constant `ENCRYPTED_KEYS = ['ai_api_key']`.
- **`save()`:** values for these keys are passed through `Crypt::encryptString()` before writing. `null` still deletes the row.
- **`saved()`:** stays raw.
- **New `secret(string $key): ?string`:** decrypts with `Crypt::decryptString()`. `aiApiKey()` uses `secret()`.

**Why not an Eloquent `encrypted` cast on `Setting::value`:** the table holds non-secret values too (theme, prompt, model), which would then all be encrypted. That makes debugging and the existing tests harder for no gain. Encrypting by key keeps the change local.

### 2. Unreadable values

`secret()` catches `DecryptException`, logs `Log::warning('Stored secret could not be decrypted', ['user_id' => …, 'key' => 'ai_api_key'])` (never the value) and returns `null`. The decrypt result is cached per instance, so one request doesn't log the warning several times.

`AppSettings::hasUnreadableAiApiKey()` is true when a row exists but `secret()` returns `null`.

- **Settings:** `SettingsController::show` adds `ai.api_key_unreadable` to the props. `Settings.vue` shows "Your saved API key can't be read any more. Enter it again." next to the key field, in the error style. Saving a new key overwrites the row, and "Remove saved key" deletes it.
- **Generation:** `ShareTextGenerator::generate()` throws `ShareTextException('Your saved API key can\'t be read any more. Enter it again in Settings → Social Media.')` when the key is unreadable, instead of the generic setup message. Otherwise the cause would be invisible.

`hasAiApiKey()` stays "a readable key exists", so the existing `has_api_key` logic doesn't change.

### 3. Migration for existing plain values

A data migration (`encrypt_ai_api_keys`) iterates all `settings` rows with `key = 'ai_api_key'`. For each:
- Try `Crypt::decryptString($value)`. If it succeeds, the value is already encrypted, so skip it.
- Otherwise write `Crypt::encryptString($value)`.

This is idempotent, so it is safe to run again or on a fresh database. `down()` decrypts back to plain text (for rollbacks) and skips values it can't decrypt.

Because `run.sh` runs `migrate --force` after resolving `APP_KEY` (from `add-authentication`), the migration always runs with the installation's key.

### 4. Rotation

The standard Laravel flow:
1. Set the new key as `APP_KEY` and the old one in `APP_PREVIOUS_KEYS`.
2. Restart. Decryption tries `APP_KEY` first, then the previous keys.
3. Run `php artisan rss:reencrypt-secrets`.
4. Remove `APP_PREVIOUS_KEYS` and restart.

`rss:reencrypt-secrets` decrypts every value in `ENCRYPTED_KEYS` across all users with the current and previous keys, and re-encrypts with `APP_KEY`. It reports how many values it re-encrypted and how many it couldn't read, and lists the affected user IDs without values.

When `APP_KEY` comes from `/app/storage/app.key`, rotating means writing the new key there or switching to the environment variable. The README describes both.

### 5. What it protects against, stated plainly

| Situation | Keys readable? |
|---|---|
| Copy of `database.sqlite` only (backup, dump, snapshot of the DB file) | No |
| Copy of the whole `/app/storage` volume, with `APP_KEY` in `app.key` | Yes |
| Copy of the volume, with `APP_KEY` from a secret (env) | No |
| Access to the running container | Yes |

The README recommends supplying `APP_KEY` through a Kubernetes or OpenShift Secret, or a Podman secret, for hosted use. In that case `run.sh` doesn't write `app.key` (as designed in `add-authentication`), so the key isn't on the volume.

## Risks / Trade-offs

- **Lost `APP_KEY`:** all stored API keys become unreadable, and every user has to enter theirs again. That is the intended failure mode. The README stresses backing up `app.key` (or the secret) separately from the database.
- **Logging:** `ShareTextGenerator::send()` logs provider error bodies (up to 2000 characters). Providers don't echo keys back in errors, but a misbehaving `OpenAI compatible` server could. The log line is changed to redact any occurrence of the current key in the body before writing it.
- **Performance:** one decryption per generation and per settings page view. Negligible.
