# container-roles Specification

## Purpose
Defines which processes one container runs, so the same image works as a single self-hosted container or split into web, worker and migration parts on a platform such as Cloud Run.

## Requirements

### Requirement: The role decides what a container runs
`CONTAINER_ROLE` SHALL select the processes: `all` (default) runs the web server, queue worker and scheduler; `web` runs only the web server; `worker` runs the queue worker and the scheduler; `migrate` runs the database migrations and exits. Any other value SHALL stop the container at start naming the allowed values.

#### Scenario: Self-hosted default
- **WHEN** a container starts without `CONTAINER_ROLE`
- **THEN** it serves the site, works the queue and runs scheduled tasks, as before

#### Scenario: Web only
- **WHEN** a container starts with `CONTAINER_ROLE=web`
- **THEN** it serves the site and runs no queue worker and no scheduler

#### Scenario: Unknown role
- **WHEN** `CONTAINER_ROLE=cron` is set
- **THEN** the container stops at start with "CONTAINER_ROLE must be all, web, worker or migrate."

### Requirement: Migrations run once per deployment
The `all` role SHALL run pending migrations at start, as today. The `migrate` role SHALL run them and exit with status 0 on success and non-zero on failure. The `web` and `worker` roles SHALL NOT run migrations.

#### Scenario: Migration job
- **WHEN** a Cloud Run job runs the image with `CONTAINER_ROLE=migrate` against a database missing a migration
- **THEN** the migration is applied and the job succeeds

#### Scenario: Several web instances
- **WHEN** three `web` instances start at once
- **THEN** none of them runs migrations

### Requirement: The worker runs scheduled tasks continuously
The `worker` role SHALL run the scheduler as a long-running process that starts due tasks every minute, without cron, and SHALL work the `default` queue before the `newsletter` queue. It SHALL answer `/up` on the listening port, so a platform that requires a port can check it.

#### Scenario: Feed refresh on a worker
- **WHEN** a `worker` container runs with CPU always allocated
- **THEN** feeds are refreshed on schedule and queued jobs such as share texts and mails are processed

#### Scenario: Worker health
- **WHEN** a platform requests `/up` on a `worker` container
- **THEN** it answers 200

### Requirement: The listening port follows PORT
The web server SHALL listen on `PORT` when it is set, otherwise on `SERVER_PORT` (default 8080). Port 9000 is not available, because php-fpm uses it inside the container.

#### Scenario: Cloud Run port
- **WHEN** Cloud Run starts the `web` container with `PORT=8080`
- **THEN** the site answers on port 8080

#### Scenario: Custom port
- **WHEN** `SERVER_PORT=9090` is set and `PORT` is not
- **THEN** the site answers on port 9090
