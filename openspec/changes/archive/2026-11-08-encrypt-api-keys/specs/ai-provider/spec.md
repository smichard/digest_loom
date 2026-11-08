# Spec Delta

## Purpose

Saved AI API keys can't be read from a copy of the database, and a key that can no longer be decrypted is reported clearly instead of failing silently.

## ADDED Requirements

### Requirement: API keys are stored encrypted
A saved API key SHALL be stored encrypted with the installation's application key. The stored value SHALL NOT contain the plain key. The key SHALL be decrypted only when it is used for a request.

#### Scenario: Database copy
- **WHEN** a user saves the key `sk-secret-123` and the `settings` table is read directly
- **THEN** no stored value contains `sk-secret-123`

#### Scenario: Use
- **WHEN** a post is added to the share list of a user with a saved key
- **THEN** the request to the AI provider carries the plain key

### Requirement: Existing keys are encrypted on upgrade
Upgrading SHALL encrypt keys that are stored in plain text. Keys that are already encrypted SHALL be left as they are.

#### Scenario: Upgrade
- **WHEN** an installation with a plain-text key is upgraded and the migrations run
- **THEN** the stored value is encrypted and generation still works with the same key

#### Scenario: Second run
- **WHEN** the migration runs again
- **THEN** the stored value is unchanged and still decrypts to the same key

### Requirement: Unreadable keys are reported
When a saved key can't be decrypted, the Social Media menu SHALL show "Your saved API key can't be read any more. Enter it again." Generation SHALL fail with a message pointing to Settings → Social Media. The log SHALL record the failure without the stored value.

#### Scenario: Application key replaced
- **WHEN** `APP_KEY` is replaced without `APP_PREVIOUS_KEYS` and a user opens the Social Media menu
- **THEN** the menu shows the unreadable-key message

#### Scenario: Generation with an unreadable key
- **WHEN** the key can't be decrypted and a post is added to the share list
- **THEN** the entry fails with "Your saved API key can't be read any more. Enter it again in Settings → Social Media." and no request is sent

#### Scenario: Entering the key again
- **WHEN** the user enters a new key and saves
- **THEN** the message disappears and generation works

### Requirement: Keys can be re-encrypted after rotating the application key
With the old application key in `APP_PREVIOUS_KEYS`, saved keys SHALL still decrypt. `php artisan rss:reencrypt-secrets` SHALL re-encrypt all saved keys with the current application key, and report how many it re-encrypted and which user IDs it couldn't read.

#### Scenario: Rotation
- **WHEN** `APP_KEY` is replaced, the old key is set in `APP_PREVIOUS_KEYS`, `rss:reencrypt-secrets` runs, and `APP_PREVIOUS_KEYS` is then removed
- **THEN** all saved keys still decrypt and generation works
