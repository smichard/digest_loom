# Proposal

## Why

Everything users entrust to the service (accounts, feed lists, stars, share texts, settings, subscriptions) lives in one SQLite file and one storage volume on a single host. A disk failure, a bad migration or an operator mistake would lose it for good. A paid service needs encrypted offsite backups that run without anyone remembering to make them, and a restore that has been tried before it's needed.

## What Changes

- **Scheduled backups:** a daily backup at `BACKUP_TIME` (default 03:30). It contains:
  - a consistent snapshot of the SQLite database, taken while the app keeps running
  - the stored thumbnails, thumbnail copies and favicons
  - the per-installation application key file, so encrypted settings stay readable after a restore
  - a manifest with checksums
- **Encryption and upload:** the archive is encrypted with `BACKUP_PASSPHRASE` before it leaves the container. It is uploaded to S3-compatible storage, such as Hetzner Object Storage, Backblaze B2, AWS S3 or MinIO.
- **Retention:** backups are kept by rule. The defaults are the last 7 daily, 8 weekly and 6 monthly backups. Older backups made by this application are deleted, and nothing else in the bucket is touched.
- **Weekly verification:** the latest backup is downloaded, decrypted and checked (checksums and SQLite integrity) without touching the live data.
- **Commands:**
  - `rss:backup` runs a backup now.
  - `rss:backup:list` shows the stored backups.
  - `rss:backup:restore <name|latest>` restores one. It puts the app into maintenance mode, replaces the database and files, runs migrations and brings the app back.
- **Run records:** every run's outcome (time, size, status, error) is recorded for monitoring, and failures are logged.
- **Opt-in:** without the backup settings, nothing changes for self-hosted installations.

## Capabilities

### New Capabilities
- `backups`: what is backed up, when, how it is protected and stored, how long it is kept, and how it is verified and restored.

### Modified Capabilities
- None.

## Impact

- **Code:**
  - Backup, list, verify and restore commands.
  - An encrypting stream writer and reader using libsodium.
  - An S3 filesystem disk and a `backup_runs` table.
  - Scheduler entries in `routes/console.php`.
- **Dependencies:**
  - `league/flysystem-aws-s3-v3` (Composer).
  - `php85-sodium` in the image.
- **Configuration:** `BACKUP_S3_ENDPOINT`, `BACKUP_S3_REGION`, `BACKUP_S3_BUCKET`, `BACKUP_S3_KEY`, `BACKUP_S3_SECRET`, `BACKUP_S3_PREFIX`, `BACKUP_PASSPHRASE`, `BACKUP_TIME`, `BACKUP_KEEP_DAILY`, `BACKUP_KEEP_WEEKLY` and `BACKUP_KEEP_MONTHLY`.
- **Operations:**
  - The passphrase must be stored outside the server; without it the backups are unreadable.
  - README gains a restore drill.
- **Relation to other changes:** independent of the product changes. `add-operational-monitoring` reads the recorded runs.
