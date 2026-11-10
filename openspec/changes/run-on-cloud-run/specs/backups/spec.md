# Spec Delta

## MODIFIED Requirements

### Requirement: Backups are opt-in
Backups SHALL run only when `BACKUP_S3_BUCKET`, `BACKUP_S3_KEY`, `BACKUP_S3_SECRET` and `BACKUP_PASSPHRASE` are set. With some but not all of them set, the scheduled backup SHALL fail and log which setting is missing. Without any of them, nothing SHALL change.

The built-in backups SHALL be available only on SQLite. On PostgreSQL, no backup SHALL be scheduled, `rss:backup`, `rss:backup:verify` and `rss:backup:restore` SHALL stop with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", and the admin console SHALL show no Backups tab, even when the backup settings are set.

#### Scenario: Not configured
- **WHEN** none of the backup settings are set
- **THEN** no backup runs and the application behaves as before

#### Scenario: Passphrase missing
- **WHEN** the S3 settings are set but `BACKUP_PASSPHRASE` is not
- **THEN** the scheduled backup records a failed run naming `BACKUP_PASSPHRASE`, and nothing is uploaded

#### Scenario: PostgreSQL
- **WHEN** `DB_CONNECTION=pgsql` and every backup setting are set, and an operator runs `rss:backup`
- **THEN** it stops with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", nothing is uploaded, and no backup is scheduled
