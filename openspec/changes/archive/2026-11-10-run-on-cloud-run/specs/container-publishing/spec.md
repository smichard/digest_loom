# Spec Delta

## MODIFIED Requirements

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
