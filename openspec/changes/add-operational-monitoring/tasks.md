# Tasks

## 1. Error reporting

- [ ] 1.1 Add `sentry/sentry-laravel`, configured only when `SENTRY_DSN` is set, with `send_default_pii` off, sample rate, environment, release from a shared version constant, and request bodies never sent (design §1). Verify with `composer audit` and a test that nothing is sent without a DSN (the "Not configured" scenario)
- [ ] 1.2 Add `Redactor::scrub()` for URLs, headers and messages, and wire it into `before_send` and `before_breadcrumb`. Verify unit tests for `/favorites?token=`, `/auth/email/{token}`, `/settings/account/email/{token}`, the signed unsubscribe URL, `_ptxn`, OIDC `code`, `Authorization`, `Cookie`, `x-api-key` and `Paddle-Signature`, and for a user context with only the ID (the "Feed token in URL", "Sign-in link" and "Signed-in user" scenarios)
- [ ] 1.3 Exclude the expected refusals from reporting and report failed jobs via `Queue::failing`. Verify the "Failed job" and "Expected refusal" scenarios with a fake transport that captures events
- [ ] 1.4 Verify the "GlitchTip" scenario manually against a GlitchTip container (`podman run glitchtip/glitchtip` with its documented setup) by triggering a test exception route in a scratch environment

## 2. Health endpoint

- [ ] 2.1 Add `GET /health` with token checking (bearer or query, `hash_equals`, 404 otherwise), the 30-second cached report, `no-store` and the per-IP throttle (design §2). Verify the "Valid token", "Wrong token" and "Liveness unchanged" scenarios and the authentication delta's "Health endpoint" scenario
- [ ] 2.2 Implement the database, disk, queue and failed-jobs checks. Verify the "Disk nearly full", "Database locked", "Queue backlog" and "Failed job" scenarios with controlled fixtures
- [ ] 2.3 Add the scheduler marker (design §4) and the feed update marker in `rss:update-feeds`, and implement the scheduler, feed update and mail checks. Verify the "One check failing", "Stalled feed updates" and "Mail failures" scenarios
- [ ] 2.4 Add the backup checks, only when backups are configured. Verify the "Missed backup" and "Backups not configured" scenarios
- [ ] 2.5 Verify the report contains no personal data: a test that runs the report with users, feeds and failed jobs present and asserts that no email, name, URL token or configuration value appears in the JSON

## 3. Heartbeat

- [ ] 3.1 Add the five-minute heartbeat when `HEARTBEAT_URL` is set, silent while health is `failing`, with errors logged only (design §3). Verify the "Healthy installation" and "Failing installation" scenarios with `Http::fake()`, and that `schedule:list` shows the entry only when configured

## 4. Documentation and checks

- [ ] 4.1 Document `SENTRY_*`, `HEALTH_TOKEN` and the thresholds, `HEARTBEAT_URL`, the check meanings, and setup guides for GlitchTip/Sentry, Uptime Kuma and Healthchecks.io in README. Note that new token-bearing routes must be added to `Redactor`. Verify the variables match the config
- [ ] 4.2 Container check: run the built image with `HEALTH_TOKEN`, stop the queue worker via supervisorctl, and verify `/health` turns `degraded` and then `failing` as jobs age. Stop cron and verify the scheduler check fails and the heartbeat stops
- [ ] 4.3 Run `php artisan test`, `vendor/bin/phpstan --memory-limit=1G` and `openspec validate add-operational-monitoring --strict`, and verify all pass

## Workflow follow-up

- Implement after `add-email-account-foundation`. The backup checks need `add-offsite-backups` to be applied first.
- Track the work in beads (`bd`), one bead per task group.
- Archive with `/opsx:archive` after review, and only after `add-paddle-billing` is archived, because the `authentication` delta builds on its version. Then verify the new `error-reporting` and `health-monitoring` main specs and the `authentication` exceptions list.
