# Tasks

## 1. PostgreSQL

- [x] 1.1 Read `DB_CONNECTION` (default `sqlite`) in `config/database.php`, add `php85-pdo_pgsql` to the image, and make `run.sh` stop on values other than `sqlite`/`pgsql` and create the SQLite file only for `sqlite` (design §1). Verify a container without `DB_CONNECTION` still uses the SQLite file, one with `DB_CONNECTION=mysql` stops with the spec's message, and one against a local `postgres:17` container starts and migrates
- [x] 1.2 Add a PostgreSQL service and a second `php artisan test` run with `DB_CONNECTION=pgsql` to `.github/workflows/tests.yml` and `.forgejo/workflows/phpunit.yml`, skipping the SQLite-specific backup tests on PostgreSQL (design §2). Verify the suite runs locally against a `postgres:17` container with `DB_CONNECTION=pgsql DB_HOST=127.0.0.1`
- [x] 1.3 Fix what the PostgreSQL run finds: make the post search `lower(...) LIKE lower(?)`, and adjust migrations and raw queries that PostgreSQL rejects (design §2). Verify the `database-backends` scenarios "Search ignores case" and "Fresh PostgreSQL database" with feature tests, and that the whole suite passes on both databases

## 2. Sessions and cache

- [ ] 2.1 Read `SESSION_DRIVER` (default `file`) in `config/session.php` and add the `sessions` table migration (design §3). Verify the "Two instances" scenario with a feature test that signs in under `SESSION_DRIVER=database` and finds the session row, the "Unique jobs across instances" scenario with `CACHE_DRIVER=database`, and that the defaults are unchanged

## 3. Public file storage

- [ ] 3.1 Make the `public` disk switchable with `PUBLIC_STORAGE_DISK`, `PUBLIC_STORAGE_BUCKET`, `PUBLIC_STORAGE_KEY`, `PUBLIC_STORAGE_SECRET`, `PUBLIC_STORAGE_ENDPOINT` and `PUBLIC_STORAGE_URL`, and make `run.sh` stop on missing bucket settings and skip `storage:link` for `s3` (design §4). Verify the `public-file-storage` scenarios "Self-hosted default" and "Incomplete settings", and "Cloud Storage" against the local SeaweedFS S3 container (star a post, find the copy in the bucket, unstar, find it gone)
- [ ] 3.2 Link stored images through the disk URL: add the shared prop `storageUrl`, use it in `Post.vue` and `FlipTile.vue`, and use `Storage::disk('public')->url()` in `StarredFeedController` and `NewsletterRenderer` (design §4). Verify the "Thumbnail in the card view", "Picture in a newsletter" and "Own domain" scenarios with feature and vitest tests, that local links are unchanged, and `npm run build`
- [ ] 3.3 Add the origin of `PUBLIC_STORAGE_URL` to `img-src` in `run.sh` when the disk is `s3` (design §4). Verify the `web-security` scenario "Images from object storage" and that `CSP_EXTRA` still replaces `img-src`, by reading the response headers of the built image with `curl -I`

## 4. Container roles

- [ ] 4.1 Split `services.conf` into per-program files, add `CONTAINER_ROLE` (`all`, `web`, `worker`, `migrate`) to `run.sh` with the program sets, migration rule and `APP_KEY` rule of design §5, and the worker's `/up`-only Caddy site with `schedule:work`. Verify the `container-roles` scenarios "Self-hosted default", "Web only", "Unknown role", "Migration job", "Several web instances" and "Worker health", and the `container-publishing` scenario "Split roles without a key", by running the built image in each role with podman
- [ ] 4.2 Listen on `PORT` when set, otherwise `SERVER_PORT` (design §5). Verify the "Cloud Run port" and "Custom port" scenarios with podman and that the image's health check still uses the chosen port

## 5. Backups on PostgreSQL

- [ ] 5.1 Make `Backups::configured()` require SQLite and make `rss:backup`, `rss:backup:verify` and `rss:backup:restore` stop on PostgreSQL with the spec's message (design §6). Verify the `backups` scenario "PostgreSQL", that no backup is scheduled, that the admin console shows no Backups tab, and that `rss:backup:list` still works

## 6. Documentation

- [ ] 6.1 Document in README and `.env.example`: `DB_CONNECTION` and the `DB_*` settings, `SESSION_DRIVER`/`CACHE_DRIVER`, the `PUBLIC_STORAGE_*` settings, `CONTAINER_ROLE` and `PORT`, backups on PostgreSQL, and a "Google Cloud Run" section with the Cloud SQL instance, bucket with HMAC keys and public read, Secret Manager, the migrate job, the worker service (min = max = 1, CPU always allocated), the web service and `TRUSTED_PROXIES=*` (design §7, Migration Plan). Verify every variable matches the config files and `run.sh`

## 7. Checks

- [ ] 7.1 Integration check with podman: a `postgres:17` container, the SeaweedFS S3 container, a `migrate` run, then a `worker` and two `web` containers on different ports with `SESSION_DRIVER=database`, `CACHE_DRIVER=database` and `PUBLIC_STORAGE_DISK=s3`. In a browser: sign in on one web container and continue on the other, add a feed and see it refreshed by the worker with thumbnails loading from the bucket without CSP violations, star and share a post, and see no Backups tab in the admin console
- [ ] 7.2 Run `php artisan test` (SQLite and PostgreSQL), `vendor/bin/phpstan --memory-limit=1G`, `npm test`, `npm run build` and `openspec validate run-on-cloud-run --strict`, and verify all pass

## Workflow follow-up

- Optional, needs a GCP project: deploy to Cloud Run following the README section and smoke-test sign-in, a feed refresh and a thumbnail.
- Archive with `/opsx:archive` after review. It is independent of the open billing and newsletter changes; check the new `database-backends`, `public-file-storage` and `container-roles` main specs and the changed `container-publishing`, `backups` and `web-security` requirements.
- Track the work in beads (`bd`), one bead per task group.
