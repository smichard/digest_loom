# Design

## Context

- The image (`docker/Dockerfile`) is Alpine with PHP 8.5, Caddy and supervisord. `docker/run.sh` builds the CSP headers, creates the SQLite file and storage folders, generates `APP_KEY` into `/app/storage/app.key` when unset, links `public/storage`, runs `migrate --force`, caches config and views, and starts supervisord with cron, Caddy, php-fpm and one queue worker (`docker/services.conf`). Cron runs `schedule:run` every minute.
- `config/database.php` hard-codes `'default' => 'sqlite'`. Only `pdo_sqlite` is installed. Three raw queries exist: the post search's `LIKE ... ESCAPE '\'` (`PostViewController`), `lower(email) = ?` (`AccountMail`) and an `INSERT ... SELECT` with bound literals (`NewsletterController`).
- `config/session.php` hard-codes `'driver' => 'file'`, `config/cache.php` reads `CACHE_DRIVER` (default `file`). A `cache` table migration exists (with `cache_locks`); there is no `sessions` table.
- Stored images go through `Storage::disk('public')` (14 call sites: thumbnails, star/share/newsletter copies, favicons, pruning, account deletion). The front end builds image URLs as the literal `storage/${path}` (`Post.vue`, `FlipTile.vue`); `StarredFeedController` uses `asset('storage/' ...)` and `NewsletterRenderer` uses `MailUrl::to('storage/' ...)`.
- Backups (`App\Backups`) copy the SQLite file with `VACUUM INTO`, tar `storage/app/public` and `app.key`, and restore by replacing them. `Backups::configured()` gates the schedule, the commands and the admin Backups tab.
- Caddy listens on `SERVER_PORT` and serves `/storage/*` from the public symlink. The CSP is built once in `run.sh` and applied by Caddy.
- Cloud Run: no persistent disk, instances come and go, `PORT` is injected, CPU is throttled outside requests unless "CPU always allocated" is set, requests arrive through Google's front end from public addresses.

## Goals / Non-Goals

**Goals:**
- One image for both deployments; the self-hosted path is byte-for-byte the same behaviour when no new variable is set.
- Every new option is a plain environment variable, so Cloud Run, Docker Compose or Kubernetes can use it alike.
- PostgreSQL support is proven by the full test suite, not by spot checks.

**Non-Goals:**
- MySQL, Redis/Memorystore, Cloud Tasks or Pub/Sub.
- Copying data from SQLite to PostgreSQL.
- Built-in backups on PostgreSQL (user decision: Cloud SQL backups take over).
- Terraform or `gcloud` automation; the README documents the setup.
- A native GCS Flysystem adapter.

## Decisions

### 1. Database connection from the environment
`config/database.php` reads `'default' => env('DB_CONNECTION', 'sqlite')` and keeps Laravel's standard `pgsql` connection (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `sslmode` `prefer`). PDO treats a host starting with `/` as a socket directory, which is how Cloud Run mounts Cloud SQL (`/cloudsql/<instance connection name>`). `run.sh` stops on any value other than `sqlite` or `pgsql`, and creates the SQLite file only for `sqlite`. The image adds `php85-pdo_pgsql`.

- *Alternative: Cloud SQL Auth Proxy sidecar over TCP.* Not needed: Cloud Run's built-in Cloud SQL connection gives the socket with IAM-managed TLS.

### 2. Database-neutral queries, proven by CI
- The search becomes `lower(title) LIKE lower(?) ESCAPE '\'` (and the same for `description`), which is case-insensitive on both and keeps SQLite's current behaviour for ASCII. PostgreSQL's `ILIKE` would need a per-driver branch.
- The other two raw queries are standard SQL; the PostgreSQL test run confirms them, and casts are added only where PostgreSQL rejects untyped bound literals in `INSERT ... SELECT`.
- Migrations are checked by running them on PostgreSQL in CI. Known SQLite-isms to look for: `change()` on columns, string defaults on booleans, and `json` columns compared as text.
- CI gets a `postgres:17` service and a second `php artisan test` run with `DB_CONNECTION=pgsql` (`RefreshDatabase` migrates it). The tests that assert SQLite internals (backups, `PRAGMA`) are skipped on PostgreSQL.

### 3. Sessions and cache
`config/session.php` reads `env('SESSION_DRIVER', 'file')`. A `sessions` table migration is added (harmless for file sessions). `CACHE_DRIVER=database` uses the existing `cache` and `cache_locks` tables, which gives shared rate limiting, `ShouldBeUnique` locks and `withoutOverlapping` across instances. The Cloud Run setup sets both to `database`.

- *Alternative: Memorystore Redis.* Faster but another paid service and a VPC connector; the load of a feed reader doesn't need it.

### 4. Public files on an S3-compatible disk
- The `public` disk becomes driver-switchable: `PUBLIC_STORAGE_DISK=local` (default) keeps today's disk; `s3` uses the S3 driver with `PUBLIC_STORAGE_BUCKET`, `PUBLIC_STORAGE_KEY`, `PUBLIC_STORAGE_SECRET`, `PUBLIC_STORAGE_ENDPOINT` (default `https://storage.googleapis.com`), region `auto`, path-style addressing and `url` = `PUBLIC_STORAGE_URL` (default `<endpoint>/<bucket>`). All 14 call sites keep using `Storage::disk('public')`, so no call site changes. Cloud Storage's S3 interoperability works with HMAC keys of a service account.
- Object ACLs aren't set per upload; the bucket uses uniform access with `allUsers` as object viewer. The images were already public on the site.
- Links use the disk's URL: a shared Inertia prop `storageUrl` (`Storage::disk('public')->url('')`, which is the site's `/storage` locally) replaces the literal `storage/` in `Post.vue` and `FlipTile.vue`, and `StarredFeedController` and `NewsletterRenderer` use `Storage::disk('public')->url($path)`. Locally the result stays an absolute `APP_URL/storage/...` in feeds and mails, as today.
- `run.sh` adds the origin of `PUBLIC_STORAGE_URL` to `img-src` when the disk is `s3`, before `CSP_EXTRA` is applied, and stops when the bucket, key or secret is missing.

- *Alternative: stream images through the app from the bucket.* Keeps `'self'` in the CSP but costs a PHP request per image and Cloud Run egress; rejected.
- *Alternative: the `league/flysystem-google-cloud-storage` adapter.* Needs a new dependency; the S3 driver is already installed for backups.

### 5. Container roles
`run.sh` reads `CONTAINER_ROLE` (default `all`) and picks a supervisord program set:

| Role | Programs | Migrations | `APP_KEY` |
|---|---|---|---|
| `all` | Caddy, php-fpm, queue worker, cron | at start | env or generated file |
| `web` | Caddy, php-fpm | no | env, required |
| `worker` | queue worker, `schedule:work`, Caddy answering only `/up` | no | env, required |
| `migrate` | none: `migrate --force`, then exit with its status | yes | env, required |

- `services.conf` is split into one file per program under `docker/services/`, and `run.sh` writes the supervisord include line for the role. The `worker` role uses a small Caddy site (`docker/Caddyfile.worker`) that returns 200 for `/up` and 404 otherwise, so it can run as a Cloud Run service with min instances 1 and CPU always allocated.
- `schedule:work` replaces cron in the worker: it runs in the foreground and starts due tasks every minute; tasks with `withoutOverlapping` keep their cache locks.
- `run.sh` exports `SERVER_PORT=${PORT:-${SERVER_PORT:-8080}}` before starting Caddy.
- Config and view caching run in every role. `storage:link` runs only for the local disk.

- *Alternative: Cloud Scheduler calling `schedule:run` in a Cloud Run job every minute.* A cold start per minute, and long tasks (feed refresh, backups) would end with the job; rejected.
- *Alternative: Cloud Run worker pools for the worker.* No port needed, but they were added recently and Cloud Run services are better known; the `/up` listener keeps both possible.

### 6. Backups on PostgreSQL
`Backups::configured()` also requires the `sqlite` connection, so the schedule, the health report's backup checks and the admin tab disappear on PostgreSQL. `rss:backup`, `rss:backup:verify` and `rss:backup:restore` check the connection first and stop with the spec's message (exit 1). `rss:backup:list` keeps working, since it only lists the bucket.

### 7. Trusted proxies on Cloud Run
Cloud Run's front end reaches the container from Google addresses, not private ones. The README tells Cloud Run operators to set `TRUSTED_PROXIES=*`; this is safe there because the container port is only reachable through the front end. No code change.

## Risks / Trade-offs

- **[Risk]** A migration or query behaves differently on PostgreSQL (types, ordering of NULLs, case). → The full suite runs against PostgreSQL in CI; sorting relies on explicit `orderBy` columns.
- **[Risk]** The bucket is public. → It holds only images the site already serves publicly; object listing is not granted to `allUsers`.
- **[Trade-off]** The health report's disk check measures the instance's in-memory filesystem on Cloud Run, which says little. → Accepted for now; adjusting it belongs with the health-monitoring spec once `add-operational-monitoring` is archived.
- **[Risk]** Two worker instances would run the scheduler twice. → The README sets the worker to min = max = 1 instance; tasks with `withoutOverlapping` or `onOneServer` additionally hold database cache locks.
- **[Risk]** Cold starts of `web` instances. → The README recommends min instances 1 for the web service.
- **[Trade-off]** No built-in, encrypted offsite backup on PostgreSQL. → Cloud SQL backups and point-in-time recovery, documented with how to restore a Cloud SQL backup.

## Migration Plan

1. Self-hosted installations: nothing to do; the defaults reproduce today's container.
2. Cloud Run (documented in the README): create the Cloud SQL instance and database, the bucket with HMAC keys and public read, the secrets; run the image as a job with `CONTAINER_ROLE=migrate`; deploy the `worker` service (min = max = 1, CPU always allocated) and the `web` service with `DB_CONNECTION=pgsql`, `SESSION_DRIVER=database`, `CACHE_DRIVER=database`, `PUBLIC_STORAGE_DISK=s3` and `TRUSTED_PROXIES=*`.
3. Each release: run the migrate job, then deploy worker and web.
4. Rollback: redeploy the previous image; migrations are additive (the new `sessions` table only).
