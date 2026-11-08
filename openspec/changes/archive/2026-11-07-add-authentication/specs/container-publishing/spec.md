# Spec Delta

## Purpose

Every installation gets its own application key that survives image updates, and the health check works behind the login.

## ADDED Requirements

### Requirement: The application key is created per installation
The image SHALL NOT contain an application key. On start, the container SHALL use `APP_KEY` from the environment if set. Otherwise it SHALL use the key stored in `/app/storage/app.key`, and create that file with a new key (mode 600) if it doesn't exist.

#### Scenario: First start
- **WHEN** a container starts with an empty storage volume and no `APP_KEY`
- **THEN** `/app/storage/app.key` is created and the application runs with that key

#### Scenario: Update keeps the key
- **WHEN** the container is recreated from a newer image with the same storage volume
- **THEN** it runs with the same key as before

#### Scenario: Two pulls of one image
- **WHEN** two installations start from the same image with separate volumes
- **THEN** their keys differ

### Requirement: The health check uses /up
The container health check SHALL request `/up` on `SERVER_PORT`.

#### Scenario: Healthy behind the login
- **WHEN** the container runs with a login configured
- **THEN** the health check reports healthy
