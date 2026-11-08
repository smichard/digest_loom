# Proposal

## Why

Each user's AI API key (`add-per-user-data`) is stored in plain text in the `settings` table in `/app/storage/database/database.sqlite`. Anyone who gets a copy of that file can read and use every key: from a backup, a support dump, a misconfigured volume snapshot or a leaked SQL export. For a hosted service, these are other people's paid credentials.

Until now, encryption wasn't worth it. `APP_KEY` was generated at image build time, so it was the same for every pull of the image and changed with every build. `add-authentication` fixes that: the key is created per installation and kept in `/app/storage/app.key`, or supplied through the `APP_KEY` environment variable.

## What Changes

- **Keys encrypted at rest:** the `ai_api_key` setting is stored encrypted with Laravel's encrypter (AES-256-CBC with MAC, keyed by `APP_KEY`). Saving encrypts it and reading decrypts it. The rest of the application keeps working with the plain value in memory only.
- **Existing keys encrypted on upgrade:** a migration encrypts plain-text keys already in the table. Running it twice does no harm.
- **Unreadable keys handled:** if a stored key can't be decrypted (e.g. `APP_KEY` was lost or replaced), the user sees "Your saved API key can't be read any more. Enter it again." in the Social Media menu. Generation fails with the same message, and the log gets a warning without the value.
- **Key rotation:** `APP_PREVIOUS_KEYS` (built into Laravel) lets old keys still decrypt after `APP_KEY` changes. A new command, `php artisan rss:reencrypt-secrets`, re-encrypts all stored keys with the current `APP_KEY`, after which the old key can be removed.
- **README:** a "Secrets and Backups" section covering:
  - What is encrypted and what it protects against.
  - Why `APP_KEY` should come from a secret, not the volume, for real protection.
  - That `app.key` must be backed up separately from the database.
  - The rotation steps.

## Capabilities

### Modified Capabilities
- `ai-provider`: the API key is stored encrypted, unreadable keys are reported, and keys can be re-encrypted after rotating `APP_KEY`.

## Out of Scope

- Encrypting other settings or data. The instructions, model and provider are not secrets. Stars and share texts are personal but not credentials.
- External secret stores (Vault, a cloud KMS) or per-user encryption keys.
- Encrypting the whole SQLite file (SQLCipher).

## Impact

- **Changed:**
  - `AppSettings` (encrypt on save and decrypt on read for `ai_api_key`, a `hasUnreadableAiApiKey()` check).
  - `SettingsController::show` (prop for the unreadable state).
  - `Settings.vue` (the message).
  - `ShareTextGenerator` (message for an unreadable key).
- **New:** a data migration `encrypt_ai_api_keys` and the command `rss:reencrypt-secrets`.
- **Tests:**
  - `AppSettingsTest` asserts the stored value is not the plain key and round-trips.
  - Tests for an unreadable key, rotation with `APP_PREVIOUS_KEYS`, and the command.
  - The existing `SettingsControllerTest` check that the key never reaches the browser stays.
- **Depends on:** `add-authentication` (per-installation `APP_KEY`) and `add-per-user-data` (`settings` with `user_id`). `bind-api-key-to-endpoint` keeps working unchanged, because it only compares endpoints and removes or replaces the key.
