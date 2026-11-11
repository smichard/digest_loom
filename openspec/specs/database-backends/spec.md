# database-backends Specification

## Purpose
Defines which databases the application runs on, how it connects to them, and where sessions and cache are kept, so it can run as one self-hosted container or as several instances sharing a managed database.

## Requirements

### Requirement: SQLite by default, PostgreSQL on request
The application SHALL use the SQLite file in the storage volume unless `DB_CONNECTION=pgsql` is set. With `pgsql` it SHALL connect to PostgreSQL with `DB_HOST`, `DB_PORT` (default 5432), `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`. A `DB_HOST` that is a directory path SHALL be used as a Unix socket directory, such as a Cloud SQL socket.

#### Scenario: Self-hosted default
- **WHEN** a container starts without `DB_CONNECTION`
- **THEN** it uses `/app/storage/database/database.sqlite` as before

#### Scenario: Cloud SQL socket
- **WHEN** `DB_CONNECTION=pgsql` and `DB_HOST=/cloudsql/project:europe-west3:rss` are set
- **THEN** the application connects to that Cloud SQL instance through its socket

#### Scenario: Unknown connection
- **WHEN** `DB_CONNECTION=mysql` is set
- **THEN** the container stops at start with "DB_CONNECTION must be sqlite or pgsql."

### Requirement: Same behaviour on both databases
Every feature SHALL behave the same on SQLite and PostgreSQL, including the migrations on an empty database. Post search SHALL match titles and descriptions case-insensitively on both. The automated tests SHALL run against both databases.

#### Scenario: Search ignores case
- **WHEN** a post is titled "Kubernetes Release" and a user on PostgreSQL searches for "kubernetes"
- **THEN** the post is found, as on SQLite

#### Scenario: Fresh PostgreSQL database
- **WHEN** the migrations run against an empty PostgreSQL database
- **THEN** they finish without errors and a user can sign in, add feeds, star and share posts

### Requirement: Shared sessions and cache
`SESSION_DRIVER` and `CACHE_DRIVER` SHALL accept `file` (default) and `database`. With `database`, sign-ins, rate limits and locks SHALL be shared by every instance using the same database.

#### Scenario: Two instances
- **WHEN** two web instances use `SESSION_DRIVER=database` and the same database, and a user signs in through one
- **THEN** the next request reaching the other instance is signed in as well

#### Scenario: Unique jobs across instances
- **WHEN** two instances with `CACHE_DRIVER=database` both try to queue a refresh of the same feed
- **THEN** only one refresh is queued
