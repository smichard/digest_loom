# Proposal

## Why

The application has no login. Anyone who can reach it can read the feeds, change settings and feeds, spend the saved AI key and edit the share list. Putting a proxy with forward-auth in front works, but only for people who already run one. A container started with plain `docker run` stays open.

The fork needs a login that is easy for a single person on a plain container and fits a homelab with an identity provider such as Authelia. It is also the base for per-user data (`add-per-user-data`), which needs to know who is logged in.

## What Changes

- **Login required everywhere:** every page and endpoint requires a logged-in user. The only exceptions are the login routes, the OIDC callback, the health check `/up`, built assets and `/favorites` with a valid token.
- **Local login from environment variables:** `AUTH_USERNAME` together with `AUTH_PASSWORD` or `AUTH_PASSWORD_HASH` (bcrypt) defines one local account. The password is never stored in the database.
- **Optional OIDC login:** `OIDC_ISSUER`, `OIDC_CLIENT_ID` and `OIDC_CLIENT_SECRET` switch on a "Sign in with …" button. It uses the authorization code flow with PKCE and discovery, so it works with Authelia, Keycloak, Authentik, Entra ID and any other standard provider.
  - Who may log in is set with `OIDC_ALLOWED_GROUPS` and/or `OIDC_ALLOWED_EMAILS`. Without either, OIDC login is refused unless `OIDC_ALLOW_ALL=true` is set.
  - An account is created on the first successful OIDC login.
- **Fail closed:** if neither a local user nor OIDC is configured, the login page explains which variables to set and nothing else is reachable.
- **"Stay signed in":** a checkbox on the login page sets a long-lived remember cookie, so a kiosk display logs in once and keeps running.
- **`/favorites` with a token:** every user gets a random feed token. `/favorites?token=…` works without a session, so feed readers and agents keep working. The token can be regenerated, which invalidates the old URL.
- **Account menu in Settings:** shows the signed-in user and how they signed in, the personal `/favorites` URL with a copy button and a "Regenerate" button, and "Sign out".
- **APP_KEY per installation:** the image no longer generates `APP_KEY` at build time. On first start, `run.sh` generates one and keeps it in `/app/storage`, unless `APP_KEY` is set in the environment. Sessions and remember cookies then survive image updates, and the key is no longer the same for everyone who pulls the image.
- **Health check:** the Docker `HEALTHCHECK` calls `/up` instead of `/`, because `/` now redirects to the login page.
- **README:** a new "Authentication" section covering local login, OIDC with an Authelia example, the `/favorites` token, kiosk use and forward-auth as an optional extra layer.

## Capabilities

### New Capabilities
- `authentication`: covers the following:
  - The login gate and its exceptions.
  - Local login from environment variables.
  - OIDC login with allowlists.
  - Remember-me sessions, sign out, the fail-closed state and login throttling.

### Modified Capabilities
- `starred-feed`: `/favorites` requires a per-user token instead of being open.
- `container-publishing`: `APP_KEY` is created per installation instead of per image build, and the health check uses `/up`.

## Out of Scope

- Per-user data. Stars, share list, settings and feeds stay shared for the whole installation in this change. `add-per-user-data` follows.
- Single logout at the identity provider. "Sign out" ends the session in this app only. An Authelia session stays active, so the next "Sign in with …" may log in without a prompt.
- Managing users or passwords in the UI, more than one local account, and two-factor login for the local account. People who want 2FA use OIDC with an identity provider that offers it.

## Impact

- **New:** `users` table and `User` model, `LoginController`, `OidcController`, `AccountController`, `Login.vue`, and an Account menu in `Settings.vue`.
- **New dependency:** one OIDC client library, chosen in task 1.1.
- **Routes:** everything in `routes/web.php` moves into an `auth` middleware group, except the exceptions above.
- **Views:** `app.blade.php` announces `/favorites?token=…` for the signed-in user. `starred-feed.blade.php` uses the same URL in `atom:link`.
- **Docker:** `docker/Dockerfile` (no `key:generate`, `HEALTHCHECK` on `/up`) and `docker/run.sh` (APP_KEY handling).
- **Tests:** every feature test that calls a route needs an authenticated user. A helper in `tests/TestCase.php` keeps this short.
- **BREAKING:** after updating, the application is unreachable until a local user or OIDC is configured. Existing `/favorites` subscriptions stop working until they are changed to the tokenised URL.
