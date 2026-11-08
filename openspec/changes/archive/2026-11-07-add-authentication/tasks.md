# Tasks

## 1. Groundwork

- [x] 1.1 Spike: choose the OIDC client library (design decision 3). Try `kovah/laravel-socialite-oidc` and `jumbojett/openid-connect-php` against a local Authelia or Keycloak container.
  - Check discovery, PKCE, nonce, ID token validation against JWKS (including a rotated key), PHP 8.5 and Laravel 13 compatibility, and recent maintenance.
  - Write the decision and the reason into this design under decision 3.

  Verify: a throwaway route completes a login against the test provider and dumps the validated claims.
- [x] 1.2 APP_KEY per installation (decision 7): remove `key:generate` from `docker/Dockerfile` and add the env → file → generate logic to `docker/run.sh`.

  Verify:
  - With a fresh volume, `/app/storage/app.key` is created with mode 600.
  - Recreating the container keeps the same key.
  - `APP_KEY` in the environment wins over the file.
- [x] 1.3 Change the Docker `HEALTHCHECK` to `/up`.

  Verify: `docker inspect --format '{{.State.Health.Status}}'` reports `healthy` with a login configured.

## 2. Users and local login

- [x] 2.1 Add the `users` migration and `User` model (decision 1). `getAuthPassword()` returns the fingerprint of the configured local password, or an empty string for OIDC users. `feed_token` is set on create.

  Verify: unit tests for the fingerprint (it changes with `AUTH_PASSWORD`, and `AUTH_PASSWORD_HASH` wins), and for `feed_token` being 40 characters and unique.
- [x] 2.2 Add the auth config to `config/auth.php` (or a new `config/rss_auth.php`): `AUTH_USERNAME`, `AUTH_PASSWORD`, `AUTH_PASSWORD_HASH`, the `OIDC_*` variables and `OIDC_SESSION_DAYS`, with the defaults from decision 3.
- [x] 2.3 Add `LoginController` with `show`, `login` and `logout`, plus throttling (decision 2), and the `rss:hash-password` command.

  Verify: feature tests cover the "Local login", "Login attempts are throttled" and "Sign out" scenarios. A test checks that `rss:hash-password` output passes `Hash::check()`.

## 3. Route protection

- [x] 3.1 Move all routes in `routes/web.php` into an `auth` group with the exceptions from decision 4. Configure the guest redirect to `/login` with the intended URL, and a 401 for JSON.

  Verify: one parameterised test hits every existing route without a session and expects a redirect or a 401. `/up` returns 200.
- [x] 3.2 Add an `actingAsUser()` helper to `tests/TestCase.php` and use it in the existing feature tests.

  Verify: `./vendor/bin/phpunit` is green.
- [x] 3.3 Fail-closed state (decision 5).

  Verify: a test with no `AUTH_*` and no `OIDC_*` shows the setup notice on `/login`, and `/` redirects there.

## 4. OIDC

- [x] 4.1 Add `OidcController` with `redirect` and `callback`, using the library from 1.1. Check the allowlist on every login, create the account on the first admitted login, and add a login time check for remember cookies of OIDC users (`OIDC_SESSION_DAYS`).

  Verify: feature tests with a faked provider (discovery, token and JWKS responses through `Http::fake()`, or the library's test hooks) cover every scenario of "OIDC login with an allowlist" and the OIDC part of "Stay signed in".
- [x] 4.2 Honour `OIDC_REDIRECT_URI`.

  Verify: a test with a forged `X-Forwarded-Host` still sends the configured redirect URI.

## 5. Starred feed token

- [x] 5.1 `StarredFeedController` looks the token up, returns 404 for a missing or unknown one, and uses the request token in `atom:link`. `app.blade.php` announces the signed-in user's URL.

  Verify: `StarredFeedTest` covers the scenarios of "The starred feed requires a token" and "The announced feed URL carries the token".

## 6. UI

- [x] 6.1 Add `Login.vue`: local form with "Stay signed in", the OIDC button, error messages and the fail-closed notice, in light and dark.
- [x] 6.2 Sidebar: the user's name and "Sign out", also in the flip view drawer.
- [x] 6.3 Settings `Account` menu with `AccountController` (`GET /settings/account`, `POST /settings/account/feed-token`). The menu shows name, method, feed URL with a copy button, Regenerate and Sign out.

  Verify: `npm run build` and `npm test` pass. In a browser at a scratch port, with both a local user and a test OIDC provider configured:
  - Log in both ways.
  - "Stay signed in" survives a browser restart.
  - Regenerating changes the URL and the old one returns 404.
  - Sign out returns to `/login`.

## 7. Documentation

- [x] 7.1 README:
  - A new "Authentication" section covering local login (with `rss:hash-password`), OIDC with an Authelia `identity_providers.oidc.clients` example (redirect URI `https://rss.example.com/auth/oidc/callback`, scopes, `groups`), the allowlist variables, `/favorites` tokens, kiosk use and optional forward-auth with a `bypass` rule for `^/favorites`.
  - Remove "No authentication or authorization built-in" from Limitations.
  - Add an upgrade note about the required variables and the changed `/favorites` URL.
  - Update the Docker examples with `AUTH_USERNAME` and `AUTH_PASSWORD`.
- [x] 7.2 Run `./vendor/bin/phpunit`, `npm test`, `./vendor/bin/phpstan analyse` and `./vendor/bin/php-cs-fixer fix --dry-run`. All pass.
