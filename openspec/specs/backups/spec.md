# backups Specification

## Purpose
Protects an installation's data against loss by making encrypted, verified backups to offsite object storage on a schedule, and by providing a tested way to restore them.

## Requirements

### Requirement: Backups are opt-in
Backups SHALL run only when `BACKUP_S3_BUCKET`, `BACKUP_S3_KEY`, `BACKUP_S3_SECRET` and `BACKUP_PASSPHRASE` are set. With some but not all of them set, the scheduled backup SHALL fail and log which setting is missing. Without any of them, nothing SHALL change.

#### Scenario: Not configured
- **WHEN** none of the backup settings are set
- **THEN** no backup runs and the application behaves as before

#### Scenario: Passphrase missing
- **WHEN** the S3 settings are set but `BACKUP_PASSPHRASE` is not
- **THEN** the scheduled backup records a failed run naming `BACKUP_PASSPHRASE`, and nothing is uploaded

### Requirement: Built-in backups need SQLite
The built-in backups SHALL be available only on SQLite. On PostgreSQL, no backup SHALL be scheduled, `rss:backup`, `rss:backup:verify` and `rss:backup:restore` SHALL stop with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", and the admin console SHALL show no Backups tab, even when the backup settings are set.

#### Scenario: PostgreSQL
- **WHEN** `DB_CONNECTION=pgsql` and every backup setting are set, and an operator runs `rss:backup`
- **THEN** it stops with "Built-in backups need SQLite. On PostgreSQL, use the database service's backups.", nothing is uploaded, and no backup is scheduled

### Requirement: Daily backup at a configured time
A backup SHALL run every day at `BACKUP_TIME` (default `03:30`, in the container's time zone), and on demand with `rss:backup`. Two backups SHALL NOT run at the same time. The application SHALL stay available while a backup runs.

#### Scenario: Scheduled
- **WHEN** backups are configured with `BACKUP_TIME=02:00`
- **THEN** a backup is made every day shortly after 02:00

#### Scenario: Overlap
- **WHEN** `rss:backup` is started while the scheduled backup is still running
- **THEN** the second run stops at once with "A backup is already running."

### Requirement: Backup contents
A backup SHALL contain:
- a consistent snapshot of the database, taken while the application keeps running
- the stored thumbnails, thumbnail copies and favicons
- the installation's application key file when there is one
- a manifest with the creation time, application version and a checksum of every file

It SHALL NOT contain sessions, caches or logs.

#### Scenario: Consistent while in use
- **WHEN** users star posts while the backup runs
- **THEN** the backup's database is a valid SQLite file that passes `PRAGMA integrity_check`

#### Scenario: Restored key
- **WHEN** the application key was generated in the storage volume (no `APP_KEY` set) and a backup is restored onto a new volume
- **THEN** saved AI API keys are readable after the restore

### Requirement: Backups are encrypted before upload
Each backup SHALL be encrypted with a key derived from `BACKUP_PASSPHRASE` before it leaves the container. Nothing readable SHALL be stored in the bucket. Decrypting with a wrong passphrase SHALL fail without producing partial data.

#### Scenario: Bucket contents
- **WHEN** someone with read access to the bucket downloads a backup
- **THEN** they cannot read the database or files without the passphrase

#### Scenario: Wrong passphrase
- **WHEN** a restore is attempted with a different `BACKUP_PASSPHRASE`
- **THEN** it fails with "The backup could not be decrypted. Check BACKUP_PASSPHRASE." and the live data is unchanged

### Requirement: Backups are stored offsite
Each backup SHALL be uploaded as one object to the S3-compatible storage at `BACKUP_S3_ENDPOINT` (or AWS when unset), in `BACKUP_S3_BUCKET` under `BACKUP_S3_PREFIX`. Its name SHALL contain the creation time. A failed upload SHALL be retried and, if it still fails, SHALL leave no partial object as a valid backup.

#### Scenario: Hetzner Object Storage
- **WHEN** `BACKUP_S3_ENDPOINT=https://fsn1.your-objectstorage.com` and the bucket settings are set
- **THEN** the daily backup appears in that bucket as `<prefix>/rss-backup-<YYYYMMDD-HHMMSS>.tar.gz.enc`

### Requirement: Retention
After each successful backup, the application SHALL keep the newest `BACKUP_KEEP_DAILY` daily backups (default 7), the newest backup of each of the last `BACKUP_KEEP_WEEKLY` weeks (default 8), and of each of the last `BACKUP_KEEP_MONTHLY` months (default 6). It SHALL delete its other backups. It SHALL only ever delete objects under its prefix that have its backup name format.

#### Scenario: After 10 days
- **WHEN** backups have run daily for 10 days with the defaults
- **THEN** the bucket holds the 7 newest dailies plus the weekly and monthly ones they don't already cover

#### Scenario: Foreign objects
- **WHEN** the bucket prefix also contains `notes.txt`
- **THEN** retention never deletes it

### Requirement: Every run is recorded
Each backup, verification and restore run SHALL record its start, end, status, size and backup name, or the error. The application SHALL keep these records for at least 90 days. Failures SHALL also be logged.

#### Scenario: Failed upload
- **WHEN** the storage rejects the credentials
- **THEN** the run is recorded as failed with the storage's error message, and the log contains a warning

### Requirement: Weekly verification
Once a week, and on demand with `rss:backup:verify`, the newest backup SHALL be downloaded, decrypted and checked against its manifest checksums, and its database SHALL pass `PRAGMA integrity_check`. This SHALL happen without changing the live data.

#### Scenario: Corrupted object
- **WHEN** the newest backup object was damaged in storage
- **THEN** the verification run is recorded as failed with "Checksum mismatch", and the live data is unchanged

### Requirement: Restore
`rss:backup:restore <name|latest>` SHALL:
1. download, decrypt and verify the backup before changing anything
2. put the application into maintenance mode
3. replace the database and stored files
4. restore the application key file when the backup has one and `APP_KEY` is not set
5. run pending migrations
6. leave maintenance mode

It SHALL require confirmation unless `--force` is given. A failure before step 3 SHALL leave the live data unchanged.

#### Scenario: Restore latest
- **WHEN** an operator runs `rss:backup:restore latest --force` on a fresh volume
- **THEN** users can sign in afterwards and find their feeds, stars, share list and settings as of the backup

#### Scenario: Older schema
- **WHEN** a backup made before a later migration is restored
- **THEN** the migration runs during the restore and the application works

### Requirement: List backups
`rss:backup:list` SHALL list the stored backups with name, size and creation time, newest first.

#### Scenario: List
- **WHEN** an operator runs `rss:backup:list`
- **THEN** the stored backups are listed newest first with their sizes
