# health-monitoring Specification

## Purpose
Tells the operator, through any uptime or heartbeat monitor, whether the installation's moving parts (database, queue, scheduler, feed updates, mail, disk and backups) are working, without exposing personal data.

## Requirements

### Requirement: Token-protected health endpoint
When `HEALTH_TOKEN` is set, `GET /health` SHALL report the installation's state to requests that send the token as `Authorization: Bearer <token>` or as `?token=<token>`. Requests without the right token, and every request when no token is configured, SHALL get 404. `/up` SHALL stay unchanged.

#### Scenario: Valid token
- **WHEN** a monitor requests `/health` with the configured bearer token
- **THEN** it gets a JSON report

#### Scenario: Wrong token
- **WHEN** `/health` is requested with a wrong token
- **THEN** the response is 404

#### Scenario: Liveness unchanged
- **WHEN** the container health check requests `/up`
- **THEN** it gets 200 without a token, as before

### Requirement: Health report
The report SHALL contain an overall `status` of `ok`, `degraded` or `failing`, and one entry per check with its status, a short message and its measured value. The overall status SHALL be the worst check status. The HTTP status SHALL be 200 for `ok` and `degraded`, and 503 for `failing`. The report SHALL NOT contain personal data, secrets or configuration values.

#### Scenario: Everything working
- **WHEN** all checks pass
- **THEN** the response is 200 with `"status": "ok"`

#### Scenario: One check failing
- **WHEN** the scheduler has not run for 10 minutes
- **THEN** the response is 503 with `"status": "failing"`, and the scheduler entry says when it last ran

### Requirement: Database and disk checks
The report SHALL check that the database can be read and written, failing otherwise. It SHALL check the free space on the storage volume: degraded below `HEALTH_DISK_MIN_FREE_PERCENT` (default 10), failing below 2 %.

#### Scenario: Disk nearly full
- **WHEN** the storage volume has 1 % free space
- **THEN** the disk check is `failing`

#### Scenario: Database locked
- **WHEN** a write to the database fails
- **THEN** the database check is `failing`

### Requirement: Queue checks
The report SHALL check the age of the oldest waiting job: degraded above `HEALTH_QUEUE_MAX_AGE_MINUTES` (default 15), failing above three times that. It SHALL report jobs that failed for good in the last 24 hours as degraded.

#### Scenario: Queue backlog
- **WHEN** the oldest waiting job has waited 20 minutes with the default threshold
- **THEN** the queue check is `degraded`

#### Scenario: Failed job
- **WHEN** a job failed for good two hours ago
- **THEN** the failed jobs check is `degraded` and shows the count

### Requirement: Scheduler, feed update and mail checks
The report SHALL be failing when the scheduler last ran more than 5 minutes ago, or the last completed feed update run is more than 30 minutes old. It SHALL be degraded when more than half of the followed feeds failed their last fetch, or when mail deliveries failed in the last 24 hours.

#### Scenario: Stalled feed updates
- **WHEN** the last completed feed update run finished 40 minutes ago
- **THEN** the feed update check is `failing`

#### Scenario: Mail failures
- **WHEN** three mail deliveries failed today
- **THEN** the mail check is `degraded` and shows the count

### Requirement: Backup checks when backups are configured
When backups are configured, the report SHALL also check them:
- **Freshness:** failing when the last successful backup is more than 26 hours old, or none exists.
- **Verification:** degraded when the latest verification failed or is more than 8 days old.

Without backup settings, these checks SHALL be absent.

#### Scenario: Missed backup
- **WHEN** backups are configured and the last successful backup was 30 hours ago
- **THEN** the backup check is `failing`

#### Scenario: Backups not configured
- **WHEN** no backup settings are set
- **THEN** the report has no backup checks

### Requirement: Scheduler heartbeat
When `HEARTBEAT_URL` is set, the scheduler SHALL request that URL every 5 minutes while the overall health status is not `failing`. A failed heartbeat request SHALL be logged and SHALL NOT affect anything else.

#### Scenario: Healthy installation
- **WHEN** `HEARTBEAT_URL=https://hc-ping.com/<uuid>` is set and the installation is healthy
- **THEN** that URL is requested every 5 minutes

#### Scenario: Failing installation
- **WHEN** the feed update check is failing
- **THEN** no heartbeat is sent, so the heartbeat monitor raises its alert

#### Scenario: Container stopped
- **WHEN** the container is stopped
- **THEN** the pings stop, and the heartbeat monitor alerts after its grace period
