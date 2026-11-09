# Proposal

## Why

Today the operator only learns that something broke when a user complains. Exceptions disappear into the container log, a stuck queue silently stops sign-in mails and digests, a dead scheduler stops feed updates, and a full disk or a failing backup goes unnoticed. A paid service needs problems to reach the operator before the users notice them.

## What Changes

- **Error reporting:** unhandled exceptions and failed queue jobs are sent to a Sentry-compatible service (Sentry or self-hosted GlitchTip) when `SENTRY_DSN` is set. Events carry the environment and release but no personal data. Feed tokens, sign-in and confirmation link tokens, cookies, authorization headers and request bodies are removed before sending.
- **Health endpoint:** `GET /health` is protected by `HEALTH_TOKEN` and reports the overall state (`ok`, `degraded`, `failing`) and each check:
  - database
  - queue backlog and age
  - failed jobs
  - scheduler liveness
  - feed update runs
  - mail failures
  - free disk space on the storage volume
  - backup freshness and verification, when backups are configured

  It returns HTTP 503 when failing, so any uptime monitor can alert on it. It contains no personal data.
- **Scheduler heartbeat:** while the installation is not failing, the scheduler requests `HEARTBEAT_URL` every 5 minutes. A heartbeat monitor (Healthchecks.io, Uptime Kuma push, Better Stack) alerts when the pings stop, which also covers a stopped container or host.
- **`/up` unchanged:** it stays the minimal, unauthenticated liveness check for the container.
- **Opt-in:** each part is off unless its setting is present.

## Capabilities

### New Capabilities
- `error-reporting`: which errors are reported to an external service, with what context, and what is scrubbed.
- `health-monitoring`: the token-protected health endpoint with its checks and thresholds, and the scheduler heartbeat.

### Modified Capabilities
- `authentication`: `/health` with a valid token joins the routes that need no session.

## Impact

- **Depends on:**
  - `add-email-account-foundation`, for the mail failure check and the sign-in token paths to scrub. Its `authentication` delta must be archived first, because this change's delta builds on that version of the requirement.
  - `add-offsite-backups`, optionally: the backup checks appear only when backups are configured.
- **Code:**
  - Sentry SDK configuration with a scrubbing `before_send` hook.
  - A `HealthController` with a check registry, and a scheduler liveness marker written every minute.
  - A heartbeat scheduler entry.
- **Dependencies:** `sentry/sentry-laravel` (Composer). The browser SDK is not used, so the CSP is unchanged.
- **Configuration:**
  - Error reporting: `SENTRY_DSN`, `SENTRY_ENVIRONMENT`, `SENTRY_TRACES_SAMPLE_RATE` (default 0).
  - Health: `HEALTH_TOKEN`, and thresholds `HEALTH_QUEUE_MAX_AGE_MINUTES`, `HEALTH_DISK_MIN_FREE_PERCENT`.
  - Heartbeat: `HEARTBEAT_URL`.
