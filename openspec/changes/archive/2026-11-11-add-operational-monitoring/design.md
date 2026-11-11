# Design

## Context

- **Logging:** exceptions are logged through Laravel's handler to `LOG_STACK=single,stderr` in the container (`bootstrap/app.php`, `config/logging.php`).
- **Container health:** `/up` is Laravel's built-in health route, used by the container's health check.
- **Queue:** the database queue (`jobs`, `failed_jobs` tables) runs under supervisord.
- **Scheduler:** it runs from crond every minute (`docker/cron`). `rss:update-feeds` runs every five minutes, and feeds record `last_fetched_at`, `last_fetch_error` and `last_fetch_succeeded_at`.
- **Mail:** the foundation's mailables log failures, and their final failures land in `failed_jobs`.
- **Backups:** `add-offsite-backups` records runs in `backup_runs` (`kind`, `status`, `finished_at`).
- **URL tokens:** secret tokens appear in URLs at `/favorites?token=`, `/auth/email/{token}`, `/settings/account/email/{token}` and the signed unsubscribe URL (`signature=`).

## Goals / Non-Goals

**Goals:**
- Monitoring works with free or self-hosted tools: GlitchTip, Uptime Kuma, Healthchecks.io.
- Health checks are cheap enough to poll every minute.
- Secrets are scrubbed by one central function, with tests per token type.

**Non-Goals:**
- Metrics endpoints (Prometheus), dashboards, log shipping.
- Frontend error reporting. That would need the browser SDK and CSP changes.
- Alert routing. The external tools decide who gets paged.
- Uptime of external services (OIDC provider, Paddle, AI providers).

## Decisions

### 1. Sentry SDK with central scrubbing
`sentry/sentry-laravel` is configured only when `SENTRY_DSN` is set:
- `send_default_pii = false`
- `traces_sample_rate = SENTRY_TRACES_SAMPLE_RATE` (default 0)
- `release` from the application version constant (`SafeHttp::USER_AGENT`'s version, moved to a shared constant)
- `environment` from `SENTRY_ENVIRONMENT` or `APP_ENV`

A `before_send` and `before_breadcrumb` callback runs every URL, header map and message through `Redactor::scrub()`. It replaces:
- the values of `token`, `signature`, `_ptxn` and `code` query parameters
- the token path segments of the known routes
- `Authorization`, `Cookie`, `Set-Cookie`, `x-api-key` and `Paddle-Signature` headers

Request bodies are dropped entirely (`max_request_body_size = never`). The user context is set to `{id}` only.

The exception handler's `dontReport` covers `ValidationException`, `AuthenticationException`, `HttpException` with status below 500 (404, 429), `QuotaExceeded` and `OidcException`, the expected refusals. Failed jobs are reported through `Queue::failing`.
- *Alternative: a generic PSR-3 log handler to Sentry.* Rejected. It loses stack context and makes scrubbing harder.

### 2. Health endpoint
`GET /health` is outside the auth group with no session middleware. `HealthController`:
- returns 404 unless `HEALTH_TOKEN` is set and matches (`hash_equals`) the bearer header or `token` query parameter
- runs a registry of check classes, each returning `{status, message, value}`
- caches the combined result for 30 seconds, so a burst of monitor polls costs one evaluation

Checks:
- **database:** `SELECT 1`, plus an upsert into the `cache` table.
- **queue:** `MIN(available_at)` of `jobs` without `reserved_at`.
- **failed jobs:** `failed_jobs` in the last 24 hours.
- **scheduler:** a `health:scheduler` cache key, set every minute by a scheduled closure.
- **feed updates:** a `health:feeds` key, set by `rss:update-feeds` on completion, plus the share of followed feeds whose last fetch failed.
- **mail:** failed mail jobs in the last 24 hours, by job class.
- **disk:** `disk_free_space` / `disk_total_space` of `storage_path()`.
- **backups:** `backup_runs`, only when `Backups::configured()`.

Responses use `Cache-Control: no-store`. The route is throttled per IP like `/favorites`.
- *Alternative: extend `/up`.* Rejected. `/up` must stay unauthenticated and trivially cheap for the container health check. Detailed state needs the token.
- *Accepting the token in the query string:* this is a convenience for monitors that can't set headers. Caddy has no access log enabled and Sentry scrubbing covers `token`. The risk is noted below.

### 3. Heartbeat
A scheduled closure runs every five minutes when `HEARTBEAT_URL` is set. It evaluates the cached health result and, unless the status is `failing`, sends a `GET` with a 10-second timeout through Laravel's HTTP client. `HEARTBEAT_URL` is operator configuration, like the OIDC issuer, so `SafeHttp` isn't used, and a heartbeat service on the LAN keeps working. Errors are logged at warning level only.

The heartbeat goes silent on `failing` instead of calling a provider-specific "fail" URL. That keeps it generic across Healthchecks.io, Uptime Kuma push monitors and Better Stack.

### 4. Scheduler liveness marker
`docker/cron` runs `schedule:run` every minute. A dedicated `Schedule::call(fn () => Cache::put('health:scheduler', now()))->everyMinute()` gives the check a reliable "last ran" timestamp, independent of whether any other task was due. The cache store is the database store from `2026_11_08_082955_create_cache_table`, so the marker survives php-fpm workers and is shared with web requests.

## Risks / Trade-offs

- **[Risk]** The health token in a query string can end up in a proxy's access log. → Prefer the header (README). The token only reveals operational status, no personal data, and is rotated by changing `HEALTH_TOKEN`.
- **[Risk]** Scrubbing misses a new token-bearing route added later. → `Redactor` has a test per known route, and README says new token routes must be registered there.
- **[Trade-off]** The 30-second cache delays the report of a recovery or failure. → Negligible against typical monitor intervals of one to five minutes.
- **[Risk]** Error volume from a broken feed floods the tracker. → Feed fetch failures are expected and handled (`FetchException`), so they are not exceptions that reach the reporter. The SDK's rate limiting applies on top.

## Migration Plan

1. Add `sentry/sentry-laravel` to Composer.
2. No migrations.
3. Deploy: nothing changes until `SENTRY_DSN`, `HEALTH_TOKEN` or `HEARTBEAT_URL` are set.
4. README covers setting up GlitchTip or Sentry, an Uptime Kuma HTTP monitor with the bearer header, and a Healthchecks.io check with a 10-minute grace period.
5. Rollback: remove the settings.
