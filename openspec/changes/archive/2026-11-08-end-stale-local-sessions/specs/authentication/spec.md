## MODIFIED Requirements

### Requirement: Local login from environment variables
When `AUTH_USERNAME` and either `AUTH_PASSWORD` or `AUTH_PASSWORD_HASH` are set, the login page SHALL offer a username and password form. `AUTH_PASSWORD_HASH` SHALL take precedence over `AUTH_PASSWORD`. The password SHALL NOT be stored in the database. On success the local account SHALL be created if it doesn't exist.

When the local account's username or password changes, or the local account is no longer configured, every browser signed in as a local account SHALL be signed out on its next request, whether it has an open session or a remember cookie. Pages SHALL redirect to the login page and JSON requests SHALL get a 401. The account's data SHALL be kept. OIDC users SHALL NOT be affected.

#### Scenario: Correct credentials
- **WHEN** `AUTH_USERNAME=admin` and `AUTH_PASSWORD=secret` are set and a visitor signs in with `admin` / `secret`
- **THEN** they are signed in, and the `users` table holds a `local` account `admin` without any password column value

#### Scenario: Wrong credentials
- **WHEN** a visitor signs in with a wrong password
- **THEN** the login page shows "Wrong username or password." and no session is created

#### Scenario: Hash wins
- **WHEN** both `AUTH_PASSWORD=old` and `AUTH_PASSWORD_HASH` (bcrypt of `new`) are set
- **THEN** `new` signs in and `old` does not

#### Scenario: Password changed
- **WHEN** a browser holds a remember cookie for the local account and `AUTH_PASSWORD` is changed and the container restarted
- **THEN** that browser is asked to sign in again

#### Scenario: Local account removed
- **WHEN** a browser is signed in as the local account `admin`, and `AUTH_USERNAME` and `AUTH_PASSWORD` are removed and the container restarted
- **THEN** its next page request redirects to the login page, a JSON request gets a 401, and `admin`'s starred posts are still in the database

#### Scenario: Username removed, password kept
- **WHEN** a browser holds a remember cookie for the local account and only `AUTH_USERNAME` is removed
- **THEN** that browser is asked to sign in again

#### Scenario: Username renamed
- **WHEN** a browser is signed in as the local account `admin` and `AUTH_USERNAME` is changed to `barry`
- **THEN** that browser is asked to sign in again

#### Scenario: OIDC users unaffected
- **WHEN** an OIDC user is signed in and the local account is removed
- **THEN** they stay signed in
