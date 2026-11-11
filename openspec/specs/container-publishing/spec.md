# container-publishing Specification

## Purpose
Defines which tags the published container image receives, so deployments can follow the newest build or pin a specific commit or release.

## Requirements

### Requirement: Branch builds are tagged with the commit and latest
Every push to `main` SHALL publish the image tagged `sha-<short commit sha>` and `latest`, after the tests pass. A push to `main` SHALL NOT add a version tag, whether or not a version tag exists in the repository.

#### Scenario: Push to main
- **WHEN** a commit is pushed to `main` and the tests pass
- **THEN** the image is published as `sha-<short sha>` and `latest`, with no version tag

#### Scenario: Tests fail
- **WHEN** a commit is pushed to `main` and the tests fail
- **THEN** no image is published

### Requirement: Version tag builds are tagged with the version
Pushing a git tag of the form `v<semver>` (for example `v3.0.0` or `v3.0.0-rc.1`) SHALL build the tagged commit, run the tests, and publish the image tagged with the version without the leading `v` (`3.0.0`, `3.0.0-rc.1`) and `sha-<short commit sha>`. A release tag build SHALL also publish `latest`; a pre-release tag build (a version with a `-` suffix) SHALL NOT move `latest`.

#### Scenario: Release tag
- **WHEN** the tag `v3.0.0` is pushed and the tests pass
- **THEN** the image is published as `3.0.0`, `sha-<short sha>` and `latest`

#### Scenario: Pre-release tag
- **WHEN** the tag `v3.0.0-rc.1` is pushed and the tests pass
- **THEN** the image is published as `3.0.0-rc.1` and `sha-<short sha>`, and `latest` is unchanged

### Requirement: Non-version tags publish nothing extra
A pushed git tag that does not start with `v` SHALL NOT start a publish. A `v` tag that is not a valid semantic version SHALL NOT produce a version image tag.

#### Scenario: Other tag
- **WHEN** a tag named `backup-2026` is pushed
- **THEN** no image build is started

#### Scenario: Invalid version
- **WHEN** a tag named `vnext` is pushed
- **THEN** no image tag named after it is published

### Requirement: The application key is created per installation
The image SHALL NOT contain an application key. On start, the container SHALL use `APP_KEY` from the environment if set. Otherwise, in the `all` role, it SHALL use the key stored in `/app/storage/app.key`, and create that file with a new key (mode 600) if it doesn't exist. The `web`, `worker` and `migrate` roles SHALL refuse to start without `APP_KEY`, because they have no volume to keep a generated key in.

#### Scenario: First start
- **WHEN** a container starts with an empty storage volume and no `APP_KEY`
- **THEN** `/app/storage/app.key` is created and the application runs with that key

#### Scenario: Update keeps the key
- **WHEN** the container is recreated from a newer image with the same storage volume
- **THEN** it runs with the same key as before

#### Scenario: Two pulls of one image
- **WHEN** two installations start from the same image with separate volumes
- **THEN** their keys differ

#### Scenario: Split roles without a key
- **WHEN** a container starts with `CONTAINER_ROLE=web` and no `APP_KEY`
- **THEN** it stops at start with "APP_KEY must be set for the web, worker and migrate roles." and generates no key

### Requirement: The health check uses /up
The container health check SHALL request `/up` on `SERVER_PORT`.

#### Scenario: Healthy behind the login
- **WHEN** the container runs with a login configured
- **THEN** the health check reports healthy
