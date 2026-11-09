# Tasks

## 1. Setup

- [x] 1.1 Add `php85-sodium` to `docker/Dockerfile` and `league/flysystem-aws-s3-v3` to Composer. Verify that the image builds and that `php85 -m` in it lists `sodium`, and that `composer audit` is clean
- [x] 1.2 Add the `BACKUP_*` config, the `backups` filesystem disk (design §3), a `Backups::configured()` check with missing-setting reporting, and the `backup_runs` table and model. Verify the "Not configured" and "Passphrase missing" scenarios with unit tests
- [x] 1.3 Add an S3 service to `docker-compose.testing.yml` (SeaweedFS with access keys, because MinIO no longer publishes images) and a test helper that skips S3-backed tests unless `BACKUP_TEST_S3_ENDPOINT` is reachable. Verify that the service starts (`podman compose -f docker-compose.testing.yml up s3`, or the same image and arguments with `podman run`) and that the helper creates and empties a test bucket

## 2. Encryption

- [x] 2.1 Add a streaming `BackupCipher` (Argon2id key derivation, secretstream XChaCha20-Poly1305 in 1 MiB chunks, `RSSBK1` header, `FINAL` tag; design §2) with a readable encrypting stream and a streaming decrypt. Verify unit tests for a round trip of a 5 MiB stream in constant memory, a wrong passphrase failing before any output, truncation being detected, and a modified byte being detected

## 3. Backup command

- [ ] 3.1 Implement `rss:backup`: lock, `VACUUM INTO` the snapshot, write the manifest, stream tar → gzip → cipher → multipart upload to a `.partial` key, then rename, and record the run (design §1, §3, §5). Verify feature tests against the S3 service from task 1.3 for "Consistent while in use" (concurrent writes during the run), the object name format and the "Overlap" scenario
- [ ] 3.2 Add retention (design §4). Verify unit tests with fixed object lists for the "After 10 days" and "Foreign objects" scenarios and the cleanup of stale `.partial` objects
- [ ] 3.3 Verify the "Failed upload" scenario: wrong credentials produce a failed run with the storage error, a log warning, and no final-named object
- [ ] 3.4 Schedule the daily backup and the pruning of old run records in `routes/console.php`. Verify that `php artisan schedule:list` shows them at `BACKUP_TIME` and that nothing is scheduled when backups aren't configured

## 4. List, verify and restore

- [ ] 4.1 Add `rss:backup:list`. Verify the "List" scenario against the S3 service
- [ ] 4.2 Add `rss:backup:verify [name|latest]` (download, decrypt, check checksums and integrity in a temp directory, record the run) and its weekly schedule. Verify the "Corrupted object" scenario by altering an object in the S3 service
- [ ] 4.3 Add `rss:backup:restore <name|latest> [--force]` with verify-before-change, maintenance mode, the pre-restore copy, the key file rule, migrations and rollback on failure (design §6). Verify the "Restore latest", "Older schema", "Wrong passphrase" and "Restored key" scenarios in feature tests on a scratch storage path

## 5. Documentation and checks

- [ ] 5.1 Document the configuration, the passphrase storage advice, retention, the commands and a step-by-step restore drill on a scratch volume in README. Verify the drill by following it once against the built image
- [ ] 5.2 Container check: run the built image with the S3 service, trigger `rss:backup`, restore into a second container with an empty volume, and verify that a signed-in user sees the same feeds and stars
- [ ] 5.3 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G` and `openspec validate add-offsite-backups --strict`, and verify all pass

## Workflow follow-up

- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review and verify the new `backups` main spec.
