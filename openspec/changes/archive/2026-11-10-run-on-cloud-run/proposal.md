# Proposal

## Why

The hosted service should run on Google Cloud Run with a managed database, so it scales, survives restarts and needs no server care. Today the image keeps all state in one container: a SQLite file, thumbnails, sessions, cache and the generated application key live on a local volume, and the queue worker and cron run beside the web server. Cloud Run has no persistent volume, may run several instances, and pauses the CPU between requests, so the image can't run there as it is.

## What Changes

- **PostgreSQL as a second database:** `DB_CONNECTION=pgsql` with the `DB_*` settings (a Cloud SQL socket path as `DB_HOST` works) makes the app use PostgreSQL. SQLite stays the default. Every feature behaves the same on both, and CI runs the test suite against both.
- **Sessions and cache can live in the database:** `SESSION_DRIVER` and `CACHE_DRIVER=database` let several instances share sign-ins, rate limits and locks. The defaults stay `file`.
- **Thumbnails and favicons in Cloud Storage:** `PUBLIC_STORAGE_DISK=s3` stores them in an S3-compatible bucket, such as Cloud Storage through its S3 API with HMAC keys, and pages, the starred feed and newsletter mails link them at `PUBLIC_STORAGE_URL`. The Content Security Policy allows images from that origin. The default stays the local volume.
- **Container roles:** `CONTAINER_ROLE` selects what the container runs: `all` (default, today's single container), `web` (web server only), `worker` (queue worker and scheduler) or `migrate` (runs migrations and exits, for a Cloud Run job). The web server listens on `PORT` when set, as Cloud Run expects.
- **Application key from the environment:** the `web`, `worker` and `migrate` roles refuse to start without `APP_KEY`, since they have no volume to keep a generated key in. Secrets such as `APP_KEY`, `DB_PASSWORD` and the Paddle keys come from environment variables, which Cloud Run fills from Secret Manager.
- **Backups follow the database:** the built-in backups stay for SQLite. On PostgreSQL they are refused with a note to use Cloud SQL's backups, and the admin console shows no Backups tab. Cloud SQL's automated backups and point-in-time recovery cover the database, and object versioning on the bucket covers the files.
- **Documentation:** a README section with the Cloud Run setup: Cloud SQL instance, bucket, secrets, the web and worker services, the migrate job, and `TRUSTED_PROXIES`.
- **Unchanged:** a self-hosted installation without these settings runs exactly as before, in one container with SQLite and a volume. No data is moved from SQLite to PostgreSQL; a Cloud Run installation starts empty.

## Capabilities

### New Capabilities
- `database-backends`: which databases the app runs on, how it connects, and where sessions and cache are kept.
- `public-file-storage`: where thumbnails, thumbnail copies and favicons are stored and how they are linked.
- `container-roles`: which processes a container runs, how a split deployment migrates, and which port it listens on.

### Modified Capabilities
- `container-publishing`: the application key requirement changes; roles without a volume need `APP_KEY`.
- `backups`: the built-in backups are available only on SQLite.
- `web-security`: the Content Security Policy also allows images from `PUBLIC_STORAGE_URL`.

## Impact

- **Code:** `config/database.php`, `config/session.php`, `config/cache.php`, `config/filesystems.php`, a sessions table migration, the post search query (case-insensitive on PostgreSQL), the thumbnail and favicon URLs in `Post.vue`, `FlipTile.vue`, `StarredFeedController` and `NewsletterRenderer`, a shared Inertia prop for the storage URL, the backup commands and admin Backups tab, `docker/Dockerfile` (`pdo_pgsql`), `docker/run.sh` and `docker/services.conf`, `docker/Caddyfile`.
- **CI:** a PostgreSQL service and a second test run in `.github/workflows/tests.yml` (and the Forgejo workflow).
- **Dependencies:** none new; the S3 driver (`league/flysystem-aws-s3-v3`) is already installed for backups.
- **Order:** independent of the open billing and newsletter changes. The health report's disk check (from `add-operational-monitoring`) keeps measuring the container's own storage; on Cloud Run that is the instance's in-memory disk.
- **GCP:** Cloud Run (two services and a job), Cloud SQL for PostgreSQL, a Cloud Storage bucket with HMAC keys, Secret Manager. Setup is documented, not automated.
