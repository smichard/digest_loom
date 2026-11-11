# Spec Delta

## ADDED Requirements

### Requirement: Built-in backups need SQLite
The built-in backups SHALL be available only on SQLite. On PostgreSQL, no backup SHALL be scheduled, `rss:backup`, `rss:backup:verify` and `rss:backup:restore` SHALL stop with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", and the admin console SHALL show no Backups tab, even when the backup settings are set.

#### Scenario: PostgreSQL
- **WHEN** `DB_CONNECTION=pgsql` and every backup setting are set, and an operator runs `rss:backup`
- **THEN** it stops with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", nothing is uploaded, and no backup is scheduled
