# Tasks

## 1. Encryption in AppSettings

- [x] 1.1 Add `ENCRYPTED_KEYS`, encryption in `save()`, `secret()` with cached decryption and logging, `aiApiKey()` via `secret()`, and `hasUnreadableAiApiKey()` (design decisions 1 and 2).

  Verify: `AppSettingsTest` covers:
  - The raw stored value differs from the key and doesn't contain it.
  - `aiApiKey()` returns the key.
  - With a different `APP_KEY` (`config(['app.key' => …])` and a fresh encrypter), `aiApiKey()` is `''`, `hasUnreadableAiApiKey()` is true, and exactly one warning without the value is logged.
  - With the old key in `app.previous_keys`, the key decrypts again.
- [x] 1.2 `SettingsController::show` adds `ai.api_key_unreadable`, and `Settings.vue` shows the message.

  Verify: `SettingsControllerTest` covers the "Application key replaced" and "Entering the key again" scenarios. The existing test that the key never reaches the browser still passes, and also asserts that the encrypted value isn't in the props.
- [x] 1.3 In `ShareTextGenerator`, add the message for an unreadable key, and redact the current key from logged provider error bodies (design, Risks).

  Verify: `ShareTextGeneratorTest` covers "Generation with an unreadable key" (`Http::assertNothingSent()`), and a provider error body containing the key is logged with `[redacted]`.

## 2. Migration and rotation

- [x] 2.1 Add the data migration `encrypt_ai_api_keys` (decision 3).

  Verify: a migration test seeds a plain key, runs the migration twice, and asserts it is encrypted once and still decrypts. It also asserts `down()` restores the plain value.
- [x] 2.2 Add the `rss:reencrypt-secrets` command (decision 4).

  Verify: a command test encrypts with key A, switches to key B with A in `previous_keys`, runs the command, removes `previous_keys`, and asserts the key still decrypts. One undecryptable row is reported by user ID without its value.

## 3. Documentation

- [x] 3.1 README, new "Secrets and Backups" section:
  - What is encrypted.
  - The protection table from design decision 5.
  - The recommendation to supply `APP_KEY` from a secret for hosted use.
  - Backing up `app.key` or the secret separately.
  - The rotation steps, for both the `app.key` file and the environment variable.

  Also update the Settings → Social Media text ("stored encrypted").
- [x] 3.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
- [x] 3.3 Manual check in a container:
  - Save a key and check with `sqlite3 /app/storage/database/database.sqlite "select value from settings where key='ai_api_key'"` that it is not readable.
  - Recreate the container and check generation works.
  - Replace `app.key` and check the message appears.
