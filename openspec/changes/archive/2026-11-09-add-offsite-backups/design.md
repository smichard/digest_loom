# Design

## Context

- **What there is to back up** (in the image, `docker/run.sh`):
  - the database: `/app/storage/database/database.sqlite`
  - stored images on the public disk: `/app/storage/app/public` (`thumbs/`, `favicons/`, `starred/`, `shared/`)
  - the generated application key, when `APP_KEY` is not set: `/app/storage/app.key`
- **Processes:** the scheduler runs from cron and the queue worker from supervisord.
- **Maintenance mode:** Laravel's maintenance mode (`artisan down`) stops web requests, and queue workers stop picking up jobs while the app is down.
- **Image packages:** the image has `php85-phar` and `php85-openssl` but not `php85-sodium`. Busybox `tar` and `gzip` are available.
- **File sizes:** the database is usually small (MBs), while the image folders can grow to GBs. The backup must stream and never hold the archive in memory.

## Goals / Non-Goals

**Goals:**
- Point-in-time consistent database snapshots without stopping the app.
- Streaming end to end: tar, then gzip, then encrypt, then multipart upload, with constant memory.
- Restores that are verified before anything live is touched.

**Non-Goals:**
- Continuous replication or point-in-time recovery between backups. The daily granularity was chosen; Litestream was considered and rejected for this change.
- Incremental or deduplicated image backups.
- Backing up `.env` or container configuration. Those belong to the operator's deployment.
- Multiple backup targets.

## Decisions

### 1. Database snapshot with `VACUUM INTO`
`VACUUM INTO '/tmp/backup-xxxx/database.sqlite'` produces a consistent, compacted copy while readers and writers continue, using SQLite's own transaction rules.
- *Alternative: copying the file.* Rejected. Copying the file plus its WAL is not consistent without locking.
- *Alternative: the SQLite online backup API.* Not reachable from PDO.

The temp directory lives on the storage volume (`/app/storage/backup-tmp`), not `/tmp`, so a large database doesn't fill the container's tmpfs. It is removed after the run.

### 2. Archive and encryption pipeline
The stored images are first mirrored into the work folder as hard links, which is the same volume and costs no space. A file deleted while the backup runs, for example by unstarring or pruning, therefore stays readable for `tar` and the manifest checksums. Files are copied where hard links fail.

The archive is `tar` (via Symfony Process) over:
- the snapshot
- `storage/app/public`
- `storage/app.key` if present
- `manifest.json`: version, created_at, file list with sizes and SHA-256

The tar output is piped through gzip and then into PHP. PHP encrypts with libsodium `crypto_secretstream_xchacha20poly1305` in 1 MiB chunks:
- The key comes from `crypto_pwhash` (Argon2id, `OPSLIMIT_MODERATE`/`MEMLIMIT_MODERATE`) over the passphrase and a random 16-byte salt.
- The file header is `RSSBK1`, then the salt, the pwhash parameters and the secretstream header.
- The last chunk is tagged `FINAL`, so truncation is detected.

`BackupCipher::encryptingStream()` returns a readable stream that encrypts while it is read (a Guzzle `PumpStream` exposed as a PHP resource), and it goes straight into a multipart upload through Flysystem's `writeStream`. `BackupCipher::decrypt()` writes each chunk only after it was authenticated. PHP stream filters were the first idea, but they can't throw a clear error in the middle of a stream.
- *Alternative: age or GPG binaries.* Rejected. Another binary and key format in the image, for a pipeline PHP's sodium does well.
- *Alternative: S3 server-side encryption.* Rejected. The storage provider could still read the data.

### 3. S3 access
A `backups` filesystem disk uses `league/flysystem-aws-s3-v3` with `endpoint`, `region`, `use_path_style_endpoint` (on when an endpoint is set) and the credentials from `BACKUP_S3_*`.
- *Alternative: `async-aws/simple-s3`, which is much smaller.* Considered, but rejected for now because Laravel's documented s3 driver is better supported. The package size cost is noted under risks.

The upload goes to a temporary key (`…enc.partial`) and is copied to the final name and the partial deleted only after the stream finishes. A failed run therefore never leaves an object with the final name. Stale `.partial` objects older than a day are removed by the retention step.

### 4. Retention
Backup names encode the UTC timestamp. After a successful upload, the command lists objects under the prefix matching `/^rss-backup-\d{8}-\d{6}\.tar\.gz\.enc$/` and computes the set to keep:
- the newest N overall (daily)
- the newest per ISO week for the last W weeks
- the newest per month for the last M months

It deletes the rest. Objects outside that pattern are never considered.

### 5. Run records and locking
A `backup_runs` table records each run:
- `id`, `kind` (`backup`, `verify`, `restore`), `status` (`running`, `succeeded`, `failed`)
- `started_at`, `finished_at`, `object_name`, `size_bytes`, `error`

Rows older than 90 days are pruned by the daily schedule. A cache lock (`Cache::lock('backup', 7200)`) prevents overlapping backup and restore runs.

The scheduler uses `->withoutOverlapping()` and `->onOneServer()`, harmless on one server. The schedule is:
- `rss:backup` daily at `BACKUP_TIME`
- `rss:backup:verify` weekly, on Sundays one hour after `BACKUP_TIME`

### 6. Restore
The backup's header carries a key check derived from the passphrase. A wrong passphrase is therefore reported as such before any data is read, and a chunk that fails to authenticate is reported as "Checksum mismatch", like a file that doesn't match the manifest.

Whether the operator set `APP_KEY` can't be read from the environment inside the container, because `run.sh` exports the key for every process. The rule uses the volume instead: an installation without its own `APP_KEY` has a generated `storage/app.key`. When that file exists, the backup's key file replaces it, and the command asks for a container restart, because running processes keep the old key. Without it, the backup's key is only stored next to the pre-restore copy, with a warning.

1. Download to the storage volume.
2. Decrypt and extract into `storage/restore-tmp`.
3. Verify the manifest checksums and `PRAGMA integrity_check`.
4. Only then:
   - `artisan down`
   - move the current database and image folders aside to `storage/pre-restore-<ts>/`, which the operator removes later
   - move the restored ones into place, using renames within the same volume
   - restore `app.key` when present and `APP_KEY` is unset
   - `migrate --force`
   - `artisan up`
5. If a step after `down` fails, move the pre-restore copies back and bring the app up again.

The command prints where the pre-restore copy is.

## Risks / Trade-offs

- **[Risk]** A lost passphrase makes all backups useless. → README says to store it in a password manager away from the server. The verification job proves the passphrase still matches the backups.
- **[Risk]** `league/flysystem-aws-s3-v3` pulls in the AWS SDK (tens of MB in the image). → Accepted for compatibility. A swap to `async-aws` stays possible behind the same disk, without spec changes.
- **[Trade-off]** Up to 24 hours of data loss. → Daily granularity was chosen; operators can run `rss:backup` more often from their own cron.
- **[Risk]** Restoring onto an installation with a different `APP_KEY` env value makes saved AI keys unreadable. → The restore warns when the backup contains a key file that differs from the effective key. The app already reports unreadable keys to users ("enter it again").
- **[Risk]** Large image folders make backups slow. → Streaming with constant memory. The cost is upload time only, at 03:30.

## Migration Plan

1. Add `php85-sodium` to the Dockerfile and `league/flysystem-aws-s3-v3` to Composer.
2. Migration: the `backup_runs` table.
3. Deploy: nothing runs until the backup settings are set. The operator then runs `rss:backup`, `rss:backup:verify` and a restore drill on a scratch volume (README).
4. Rollback: remove the settings. Stored backups stay in the bucket and remain restorable with this version.
